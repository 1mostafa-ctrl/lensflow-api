<?php
// File purpose: base controller that all API controllers extend.

namespace App\Http\Controllers; // Namespace for controllers.

use Illuminate\Foundation\Auth\Access\AuthorizesRequests; // Enables $this->authorize() via Policies.

abstract class Controller // Base class for all controllers.
{
    use AuthorizesRequests; // Adds the authorize() method for Policy checks.
}