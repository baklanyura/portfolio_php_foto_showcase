<?php

namespace App\Http\Controllers;

use App\Models\SalaryReport;
use App\Models\User;
use App\Services\SalaryReportService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

class SalaryReportController extends Controller
{
    public function __construct()
    {
        $this->validator = new ValidationJsonResponse();
    }

    public function getDefaultPeriod()
    {
        $now = \Carbon\Carbon::now();
        $prevWeek = \Carbon\Carbon::now()->previous("week");
          $ret["start_date"] = $prevWeek->startOfWeek()->format("Y-m-d");
        $ret["end_date"] = $now->startOfWeek()->format("Y-m-d H:i");

        return $ret;
    }

    public function write(Request $request)
    {
        $validated = $this->validator->validate($request, [
            "date_start" => ["date", "required"],
            "date_end" => ["date", "required"],
            "user_ids" => ["array", "required"],
        ]);

        if (is_object($validated)) {
            return $validated;
        }

        $date_start = new Carbon($validated["date_start"]);
        $date_end = new Carbon($validated["date_end"]);

        $newSalaryReports = [];
        while ($date_end >= $date_start) {
            foreach ($validated["user_ids"] as $user_id) {
                $newEntry["user_id"] = $user_id;
                $newEntry["date"] = $date_start->format("Y-m-d");
                $newSalaryReports[] = $newEntry;
            }
            $date_start->next("day");
        }

        $date_start = new Carbon($validated["date_start"]);
        foreach ($validated["user_ids"] as $user_id) {
            $salaryReports = SalaryReport::where("user_id", $user_id)
                ->whereBetween("date", [
                    $date_start->format("Y-m-d"),
                    $date_end->format("Y-m-d"),
                ])
                ->delete();
        }

        SalaryReport::insert($newSalaryReports);

        return response()->json(["status" => "ok"]);
    }

    public function index(Request $request)
    {
        $validated = $this->validator->validate($request, [
            "start_date" => ["date"],
            "end_date" => ["date"],
            "users_ids" => ["array"],
        ]);
        if (is_object($validated)) {
            return $validated;
        }

        if (
            !isset($validated["start_date"]) &&
            !isset($validated["end_date"])
        ) {
            $default_period = $this->getDefaultPeriod();
            $start_date = new Carbon($default_period["start_date"]);
            $end_date = new Carbon($default_period["end_date"]);
        } else {
            $start_date = new Carbon($validated["start_date"]);
            $end_date = new Carbon($validated["end_date"]);
        }

        $daysBetweenDates = $end_date->diffInDays($start_date) + 1;

        //can be optimized
        $reportByDates = SalaryReport::whereBetween("date", [
            $start_date->format("Y-m-d"),
            $end_date->format("Y-m-d"),
        ])->get();
        if (!isset($validated["users_ids"])) {
            $users = UserController::chosenRoleUsers("all");
            $user_ids = [];
            foreach ($users as $user) {
                $user_ids[] = $user["id"];
            }
        } else {
            $user_ids = $validated['users_ids'];
        }

        $filtered_ids = $this->whichUsersIsPayed(
            $reportByDates,
            $user_ids,
            $daysBetweenDates,
            $start_date,
            $end_date
        );
        $filtered_users_data = [];
        foreach ($filtered_ids as $category => $users) {
            if (!stristr($category, "days")) {
                switch ($category){
                    case "only_in_payed":
                        $request = new Request([
                            "date_start" => $start_date->format("Y-m-d"),
                            "date_end" => $end_date->format("Y-m-d"),
                            "user_ids" => $users,
                        ]);
                        break;
                    case "in_not_payed":
                        $request = new Request([
                            "date_start" => $start_date->format("Y-m-d"),
                            "date_end" => $end_date->format("Y-m-d"),
                            "user_ids" => $users,
                            "in_not_payed_days" => $filtered_ids['in_not_payed_days']
                        ]);
                        break;
                    case "in_payed":
                        $request = new Request([
                            "date_start" => $start_date->format("Y-m-d"),
                            "date_end" => $end_date->format("Y-m-d"),
                            "user_ids" => $users,
                            "in_payed_days" => $filtered_ids['in_payed_days']
                        ]);
                        break;
                }

                $salaryReportForCategory = $this->getSalaryReport($request);
                if (!is_object($salaryReportForCategory)) {
                    $filtered_users_data[$category] = $salaryReportForCategory;
                }
            } else {
                $filtered_users_data[$category] = $users;
            }
        }
        unset($filtered_users_data['in_payed_days']);
        unset($filtered_users_data['in_not_payed_days']);
            return response()->json(["users" => $filtered_users_data]);
    }


    public function getSalaryReport(Request $request)
    {
        $validated = $this->validator->validate($request, [
            "date_start" => ["date", "date_format:Y-m-d", "required"],
            "date_end" => ["date", "date_format:Y-m-d", "required"],
            "user_ids" => ["array", "required"],
            "in_payed_days" => ["array"],
            "in_not_payed_days" => ["array"],
        ]);

        if (is_object($validated)) {
            return $validated;
        }

        $users = [];
        $period = [
            "date_start" => $validated["date_start"],
            "date_end" => $validated["date_end"],
        ];

        foreach ($validated["user_ids"] as $user_id) {
            $user = User::find($user_id);
            if (!is_null($user)) {
                $reportForuser = new SalaryReportService(
                    $user->id,
                    $user->whichRole(),
                    $period
                );
                $in_payed_days = $validated['in_payed_days'][$user_id] ?? array();
                $in_not_payed_days = $validated['in_not_payed_days'][$user_id] ?? array();
                $userFinances = $reportForuser::whichRoleReportForSalaryTable($in_payed_days,$in_not_payed_days);
                $users[$user_id] = [
                    "user_id" => $user->id,
                    "user_name" => $user->name,
                    "user_role" => $user->whichRole(),
                ];
                foreach ($userFinances as $key => $value) {
                    $users[$user_id][$key] = $value;
                }
            }
        }
        return $users;
    }




    /**
     * Basic method for index salary report page
     *
     * @param Collection $reportByDates
     * @param array $user_ids
     * @param int $daysBetweenDates
     * @return array[]
     */
    private function whichUsersIsPayed(
        Collection $reportByDates,
        array      $user_ids,
        int        $daysBetweenDates,
                   $start_date,
                   $end_date
    ): array
    {
        $start_date_dump = $start_date->format("Y-m-d");
        $only_in_payed_ids = [];
        $in_payed_ids = [];
        $in_not_payed_ids = [];
        foreach ($user_ids as $user_id) {
            if ($daysBetweenDates == $reportByDates->where("user_id", $user_id)->count()) {
                $only_in_payed_ids[] = $user_id;
            } else {
                if ($reportByDates->where("user_id", $user_id)->isNotEmpty()) {
                    foreach ($reportByDates->where("user_id", $user_id) as $item) {
                        $in_payed_days[$user_id][] = $item->date;
                    }
                    $in_payed_ids[] = $user_id;
                }
                $start_date = new Carbon($start_date_dump);
                while ($start_date <= $end_date) {
                    if (isset($in_payed_days[$user_id])) {
                        if (!in_array($start_date->format("Y-m-d"),$in_payed_days[$user_id])) {
                            $in_not_payed_days[$user_id][] = $start_date->format("Y-m-d");
                        }
                    } else {
                        $in_not_payed_days[$user_id][] = $start_date->format("Y-m-d");
                    }

                    $start_date->next("day");
                }
                $in_not_payed_ids[] = $user_id;
            }
        }
        return [
            "only_in_payed" => $only_in_payed_ids,
            "in_payed" => $in_payed_ids,
            "in_payed_days" => $in_payed_days ?? null,
            "in_not_payed" => $in_not_payed_ids,
            "in_not_payed_days" => $in_not_payed_days ?? null,
        ];
    }

}
