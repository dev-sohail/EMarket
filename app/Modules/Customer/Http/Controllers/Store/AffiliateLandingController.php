<?php

namespace App\Modules\Customer\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Modules\Customer\Contracts\AffiliateServiceInterface;

class AffiliateLandingController extends Controller
{
    public function __construct(protected AffiliateServiceInterface $affiliateService) {}

    /**
     * Public affiliate program landing page with details and terms.
     */
    public function landing()
    {
        $state = 'guest';
        $affiliate = null;

        if (! affiliate_enabled()) {
            $state = 'disabled';
        } elseif ($user = auth()->user()) {
            $customer = $user->customer;
            $affiliate = $customer ? $this->affiliateService->findByCustomer($customer) : null;

            $state = match (true) {
                $affiliate === null => 'eligible',
                $affiliate->status === 'pending' => 'pending',
                $affiliate->status === 'suspended' => 'suspended',
                default => 'active',
            };
        }

        return view('store.affiliate', compact('state', 'affiliate'));
    }
}
