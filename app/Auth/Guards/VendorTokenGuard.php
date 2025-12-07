<?php

namespace App\Auth\Guards;

use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Http\Request;

class VendorTokenGuard implements Guard
{
    protected $request;
    protected $provider;
    protected $user;

    public function __construct(UserProvider $provider, Request $request)
    {
        $this->provider = $provider;
        $this->request = $request;
    }

    public function user()
    {
        if ($this->user !== null) {
            return $this->user;
        }

        $token = $this->getTokenForRequest();
        if (!$token) {
            return null;
        }

        $this->user = $this->provider->retrieveByCredentials(['auth_token' => $token]);
        return $this->user;
    }

    public function validate(array $credentials = [])
    {
        return !is_null($this->provider->retrieveByCredentials($credentials));
    }

    public function check()
    {
        return !is_null($this->user());
    }

    public function guest()
    {
        return !$this->check();
    }

    public function id()
    {
        return $this->user() ? $this->user()->getAuthIdentifier() : null;
    }

    public function getTokenForRequest()
    {
        $token = $this->request->bearerToken();
        return $token;
    }

    public function setUser(\Illuminate\Contracts\Auth\Authenticatable $user)
    {
        $this->user = $user;
        return $this;
    }

    // 🔥 AGREGA ESTE MÉTODO PARA QUE NO SEA ABSTRACT
    public function hasUser()
    {
        return !is_null($this->user());
    }
}