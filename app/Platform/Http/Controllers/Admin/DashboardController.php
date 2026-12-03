<?php

namespace App\Platform\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Platform\Console\Overview;
use App\Platform\Models\Customer;
use App\Platform\Models\Order;

/** Poste de pilotage de la console : revenus, clients, sites, IA, travail à traiter, état des services. */
class DashboardController extends Controller
{
    public function __invoke(Overview $overview)
    {
        $months = $overview->revenueByMonth();

        return view('platform.admin.dashboard', [
            'currency' => $overview->currency(),
            'months' => $months,
            'thisMonth' => $months[11]['total'],
            'lastMonth' => $months[10]['total'],
            'revenue' => $overview->revenueThisMonth(),
            'recurring' => $overview->recurring(),
            'customers' => $overview->customers(),
            'customersByMonth' => $overview->customersByMonth(),
            'sites' => $overview->sites(),
            'ai' => $overview->ai(),
            'todo' => $overview->todo(),
            'health' => $overview->health(),
            'orders' => Order::query()->with('customer')->latest('id')->limit(8)->get(),
            'latestCustomers' => Customer::query()->latest('id')->limit(6)->get(),
        ]);
    }
}
