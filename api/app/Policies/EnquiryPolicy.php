<?php

namespace App\Policies;

use App\Models\Enquiry;
use App\Models\User;

class EnquiryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('enquiries.view');
    }

    public function view(User $user, Enquiry $enquiry): bool
    {
        return $user->checkPermissionTo('enquiries.view');
    }

    public function update(User $user, Enquiry $enquiry): bool
    {
        return $user->checkPermissionTo('enquiries.update');
    }

    public function delete(User $user, Enquiry $enquiry): bool
    {
        return $user->checkPermissionTo('enquiries.delete');
    }
}
