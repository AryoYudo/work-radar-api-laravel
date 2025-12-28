<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Carbon\CarbonPeriod;


class TaskController extends Controller
{
    public function listData(Request $request)
    {
        $userId = auth('api')->id();

        $tasks = DB::table('tasks')
            ->leftJoin('task_schedule', 'tasks.id', '=', 'task_schedule.task_id')
            ->where('tasks.user_id', $userId)
            ->orderBy('tasks.created_at', 'desc')
            ->select([
                'tasks.id',
                'tasks.title',
                'tasks.start_time',
                'tasks.end_time',
                'tasks.priority',
                'tasks.is_recurring',
                'tasks.is_done',
                'tasks.created_at',
                'task_schedule.task_date as deadline', // ⬅️ DEADLINE
            ])
            ->get();

        return response()->json([
            'data' => $tasks
        ]);
    }


    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'is_done' => 'required|boolean'
        ]);

        $userId = auth('api')->id();

        $updated = DB::table('tasks')
            ->where('id', $id)
            ->where('user_id', $userId)
            ->update([
                'is_done' => $request->is_done,
            ]);

        if (!$updated) {
            return response()->json([
                'message' => 'Task tidak ditemukan'
            ], 404);
        }

        return response()->json([
            'message' => 'Status task berhasil diupdate',
            'is_done' => $request->is_done
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'title'        => 'required|string',
            'start_time'   => 'required',
            'end_time'     => 'required',
            'priority'     => 'required|in:low,medium,high',
            'is_recurring' => 'required|boolean',
        ]);

        // 🔐 USER DARI BEARER TOKEN
        $user = auth('api')->user();

        DB::beginTransaction();

        try {
            $taskId = DB::table('tasks')->insertGetId([
                'user_id'      => $user->id, // ⬅️ DARI TOKEN
                'title'        => $request->title,
                'start_time'   => $request->start_time,
                'end_time'     => $request->end_time,
                'priority'     => $request->priority,
                'is_recurring' => $request->is_recurring,
                'created_at'   => now()
            ]);

            // 🟢 TASK SEKALI
            if (!$request->is_recurring) {
                $request->validate([
                    'date' => 'required|date'
                ]);

                DB::table('task_schedule')->insert([
                    'task_id'   => $taskId,
                    'task_date' => $request->date,
                ]);
            }

            // 🔁 TASK BERULANG
            if ($request->is_recurring) {
                $request->validate([
                    'days'   => 'required|array|min:1',
                    'days.*' => 'integer|between:0,6'
                ]);

                foreach ($request->days as $day) {
                    DB::table('task_recurrence')->insert([
                        'task_id'     => $taskId,
                        'day_of_week' => $day
                    ]);
                }
            }

            DB::commit();

            return response()->json([
                'message' => 'Task berhasil dibuat'
            ], 201);

        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }
    public function updateTask(Request $request, $id)
    {
        $user = auth('api')->user();

        $task = DB::table('tasks')
            ->where('id', $id)
            ->where('user_id', $user->id)
            ->first();

        if (!$task) {
            return response()->json([
                'message' => 'Task tidak ditemukan'
            ], 404);
        }

        $request->validate([
            'title'        => 'required|string',
            'start_time'   => 'required',
            'end_time'     => 'required',
            'priority'     => 'required|in:low,medium,high',
            'is_recurring' => 'required|boolean',
        ]);

        DB::beginTransaction();

        try {
            DB::table('tasks')->where('id', $id)->update([
                'title'        => $request->title,
                'start_time'   => $request->start_time,
                'end_time'     => $request->end_time,
                'priority'     => $request->priority,
                'is_recurring' => $request->is_recurring,
            ]);

            // 🔁 HAPUS DATA LAMA
            DB::table('task_schedule')->where('task_id', $id)->delete();
            DB::table('task_recurrence')->where('task_id', $id)->delete();

            // 🟢 TASK SEKALI
            if (!$request->is_recurring) {
                $request->validate([
                    'date' => 'required|date'
                ]);

                DB::table('task_schedule')->insert([
                    'task_id'   => $id,
                    'task_date' => $request->date
                ]);
            }

            // 🔁 TASK BERULANG
            if ($request->is_recurring) {
                $request->validate([
                    'days'   => 'required|array|min:1',
                    'days.*' => 'integer|between:0,6'
                ]);

                foreach ($request->days as $day) {
                    DB::table('task_recurrence')->insert([
                        'task_id'     => $id,
                        'day_of_week' => $day
                    ]);
                }
            }

            DB::commit();

            return response()->json([
                'message' => 'Task berhasil diupdate'
            ]);

        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }
    public function deleteTasks($id)
    {
        $user = auth('api')->user();

        $task = DB::table('tasks')
            ->where('id', $id)
            ->where('user_id', $user->id)
            ->first();

        if (!$task) {
            return response()->json([
                'message' => 'Task tidak ditemukan'
            ], 404);
        }

        DB::table('tasks')->where('id', $id)->delete();

        return response()->json([
            'message' => 'Task berhasil dihapus'
        ]);
    }
    public function analitikTask()
    {
        $user = auth('api')->user();
        $today = Carbon::today();

        // ======================
        // TOTAL TASK
        // ======================
        $totalTasks = DB::table('tasks')
            ->where('user_id', $user->id)
            ->count();

        // ======================
        // TASK SELESAI
        // ======================
        $doneTasks = DB::table('tasks')
            ->where('user_id', $user->id)
            ->where('is_done', true)
            ->count();

        // ======================
        // TASK SEKALI (JOIN schedule)
        // ======================
        $oneTimeTasks = DB::table('tasks')
            ->join('task_schedule', 'tasks.id', '=', 'task_schedule.task_id')
            ->where('tasks.user_id', $user->id)
            ->select('tasks.is_done', 'task_schedule.task_date')
            ->get();

        $inProgress = DB::table('tasks')
            ->join('task_schedule', 'tasks.id', '=', 'task_schedule.task_id')
            ->where('tasks.user_id', $user->id)
            ->where('tasks.is_done', false)
            ->whereDate('task_schedule.task_date', '>=', Carbon::today())
            ->count();

        $overdue = DB::table('tasks')
            ->join('task_schedule', 'tasks.id', '=', 'task_schedule.task_id')
            ->where('tasks.user_id', $user->id)
            ->where('tasks.is_done', false)
            ->whereDate('task_schedule.task_date', '<', Carbon::today())
            ->count();


        // ======================
        // PROGRESS %
        // ======================
        $progress = $totalTasks > 0
            ? round(($doneTasks / $totalTasks) * 100, 1)
            : 0;

        // ======================
        // DISTRIBUSI PRIORITAS
        // ======================
        $priorityDistribution = DB::table('tasks')
            ->where('user_id', $user->id)
            ->select('priority', DB::raw('COUNT(*) as total'))
            ->groupBy('priority')
            ->pluck('total', 'priority');

        // ======================
        // TREND MINGGUAN (4 MINGGU)
        // ======================
        $weeklyTrend = [];

        for ($i = 3; $i >= 0; $i--) {
            $start = Carbon::now()->subWeeks($i)->startOfWeek();
            $end   = Carbon::now()->subWeeks($i)->endOfWeek();

            $count = DB::table('tasks')
                ->where('user_id', $user->id)
                ->where('is_done', true)
                ->whereBetween('created_at', [$start, $end])
                ->count();

            $weeklyTrend[] = $count;
        }

        // ======================
        // INSIGHT
        // ======================
        $insight = $inProgress > $doneTasks
            ? 'Banyak tugas sedang dikerjakan. Fokus selesaikan tugas yang sudah dimulai.'
            : 'Progres kamu bagus. Pertahankan konsistensi!';

        return response()->json([
            'summary' => [
                'total_tasks'     => $totalTasks,
                'done_tasks'      => $doneTasks,
                'in_progress'     => $inProgress,
                'overdue_tasks'   => $overdue,
                'progress_percent'=> $progress
            ],
            'priority_distribution' => [
                'high'   => $priorityDistribution['high']   ?? 0,
                'medium' => $priorityDistribution['medium'] ?? 0,
                'low'    => $priorityDistribution['low']    ?? 0,
            ],
            'weekly_trend' => [
                'week_1' => $weeklyTrend[0],
                'week_2' => $weeklyTrend[1],
                'week_3' => $weeklyTrend[2],
                'week_4' => $weeklyTrend[3],
            ],
            'insight' => $insight
        ]);
    }

    public function calendar(Request $request)
    {
        $user = auth('api')->user();

        $month = $request->query('month', now()->month);
        $year  = $request->query('year', now()->year);

        $startDate = Carbon::create($year, $month, 1);
        $endDate   = $startDate->copy()->endOfMonth();

        $period = CarbonPeriod::create($startDate, $endDate);

        $calendar = [];

        // =========================
        // TASK SEKALI
        // =========================
        $oneTimeTasks = DB::table('tasks')
            ->join('task_schedule', 'tasks.id', '=', 'task_schedule.task_id')
            ->where('tasks.user_id', $user->id)
            ->whereBetween('task_schedule.task_date', [$startDate, $endDate])
            ->select(
                'tasks.id',
                'tasks.title',
                'tasks.start_time',
                'tasks.end_time',
                'task_schedule.task_date'
            )
            ->get();

        foreach ($oneTimeTasks as $task) {
            $date = Carbon::parse($task->task_date)->toDateString();

            $duration = Carbon::parse($task->start_time)
                ->diffInMinutes(Carbon::parse($task->end_time)) / 60;

            $calendar[$date]['tasks'][] = [
                'id' => $task->id,
                'title' => $task->title,
                'start_time' => substr($task->start_time, 0, 5),
                'end_time' => substr($task->end_time, 0, 5),
                'duration_hours' => $duration
            ];

            $calendar[$date]['total_hours'] =
                ($calendar[$date]['total_hours'] ?? 0) + $duration;
        }

        // =========================
        // TASK BERULANG
        // =========================
        $recurringTasks = DB::table('tasks')
            ->join('task_recurrence', 'tasks.id', '=', 'task_recurrence.task_id')
            ->where('tasks.user_id', $user->id)
            ->select(
                'tasks.id',
                'tasks.title',
                'tasks.start_time',
                'tasks.end_time',
                'task_recurrence.day_of_week'
            )
            ->get();

        foreach ($period as $date) {
            $dayOfWeek = $date->dayOfWeek; // 0 = Minggu

            foreach ($recurringTasks as $task) {
                if ($task->day_of_week == $dayOfWeek) {

                    $duration = Carbon::parse($task->start_time)
                        ->diffInMinutes(Carbon::parse($task->end_time)) / 60;

                    $d = $date->toDateString();

                    $calendar[$d]['tasks'][] = [
                        'id' => $task->id,
                        'title' => $task->title,
                        'start_time' => substr($task->start_time, 0, 5),
                        'end_time' => substr($task->end_time, 0, 5),
                        'duration_hours' => $duration
                    ];

                    $calendar[$d]['total_hours'] =
                        ($calendar[$d]['total_hours'] ?? 0) + $duration;
                }
            }
        }

        return response()->json([
            'month' => (int)$month,
            'year' => (int)$year,
            'calendar' => $calendar
        ]);
    }


}
