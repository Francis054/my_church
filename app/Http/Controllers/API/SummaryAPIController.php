<?php

namespace App\Http\Controllers\API;

use App\Enum\APIActions;
use App\Enum\Role;
use App\Http\Controllers\AppBaseController;
use App\Models\DuesPayment;
use App\Models\Member;
use App\Models\Tithe;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The numbers on the dashboard. */
class SummaryAPIController extends AppBaseController
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = [
            'members' => Member::count(),
            'new_members_this_month' => Member::where('created_at', '>=', now()->startOfMonth())->count(),
        ];

        if ($request->user()->role !== Role::SECRETARY) {
            $data['giving'] = [
                'year' => now()->year,
                'tithes' => $this->byMonth(Tithe::class),
                'dues' => $this->byMonth(DuesPayment::class),
            ];
        }

        return $this->successResponse($data, APIActions::GET);
    }

    /**
     * This year's total for each month, January first.
     *
     * @param  class-string<Tithe|DuesPayment>  $model
     * @return array<int, string>
     */
    private function byMonth(string $model): array
    {
        $days = $model::whereBetween('paid_on', [now()->startOfYear()->toDateString(), now()->endOfYear()->toDateString()])
            ->groupBy('paid_on')->selectRaw('paid_on, sum(amount_paid) as total')->get();

        return array_map(fn (int $month) => Money::toCedis(
            $days->filter(fn ($day) => $day->paid_on->month === $month)->sum(fn ($day) => Money::toPesewas($day->total))
        ), range(1, 12));
    }
}
