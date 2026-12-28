<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\WeeklyAvailability;
use App\Repositories\AvailabilityRepository;
use App\Traits\ApiResponser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class AvailabilityApiController extends Controller
{
    use ApiResponser;

    protected $availabilityRepo;

    public function __construct(AvailabilityRepository $availabilityRepo)
    {
        $this->availabilityRepo = $availabilityRepo;
    }

    /**
     * @OA\Get(
     *     path="/api/availabilities",
     *     deprecated=true,
     *     summary="Old: list single-day availabilities",
     *     description="Fetches a list of availability submissions for the authenticated employee. Can be filtered by status.",
     *     tags={"Availability"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="status",
     *         in="query",
     *         description="Filter by status (pending, approved, rejected)",
     *         required=false,
     *         @OA\Schema(type="string", enum={"pending", "approved", "rejected"})
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Availabilities retrieved successfully.",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="Success"),
     *             @OA\Property(property="message", type="string", example="Availabilities fetched."),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="status", type="boolean", example=true),
     *                 @OA\Property(property="message", type="string", example="Availabilities retrieved successfully"),
     *                 @OA\Property(property="pending_count", type="integer", example=2),
     *                 @OA\Property(property="approved_count", type="integer", example=5),
     *                 @OA\Property(property="rejected_count", type="integer", example=1),
     *                 @OA\Property(property="availabilities", type="array",
     *                     @OA\Items(type="object",
     *                         @OA\Property(property="id", type="integer", example=1),
     *                         @OA\Property(property="date", type="string", example="2027-01-04"),
     *                         @OA\Property(property="shift", type="string", example="Morning"),
     *                         @OA\Property(property="user_notes", type="string", example="Available for extra hours"),
     *                         @OA\Property(property="admin_notes", type="string", nullable=true),
     *                         @OA\Property(property="status", type="string", example="pending")
     *                     )
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function index(Request $request)
    {
        $status = $request->query('status');
        $result = $this->availabilityRepo->getUserAvailabilities($status);
        return $this->successResponse($result, 'Availabilities fetched.');
    }

    /**
     * @OA\Post(
     *     path="/api/availabilities/store",
     *     deprecated=true,
     *     summary="Old: submit a single day (use week/store)",
     *     description="Employee submits their availability for a specific date and shift.",
     *     tags={"Availability"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"date", "shift"},
     *             @OA\Property(property="date", type="string", format="date", example="2027-01-04"),
     *             @OA\Property(property="shift", type="string", example="9AM to 9PM Morning"),
     *             @OA\Property(property="user_notes", type="string", example="Can work anytime")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Availability submitted successfully.",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="Success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="status", type="boolean", example=true),
     *                 @OA\Property(property="message", type="string", example="Availability submitted successfully"),
     *                 @OA\Property(property="availability", type="object")
     *             )
     *         )
     *     )
     * )
     */
    public function store(Request $request)
    {
        $request->validate([
            'date' => 'required|date|after_or_equal:today',
            'shift' => 'required|string',
            'user_notes' => 'nullable|string'
        ]);

        $result = $this->availabilityRepo->createAvailability($request->all());

        if (!$result['status']) {
            return $this->errorResponse($result['message'], null, $result['code'] ?? 422);
        }

        return $this->successResponse($result, 'Availability submitted successfully.');
    }

    /**
     * @OA\Post(
     *     path="/api/availabilities/update/{id}",
     *     deprecated=true,
     *     summary="Old: update a single day (use week/update)",
     *     description="Update a previously submitted availability if it is still pending.",
     *     tags={"Availability"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="date", type="string", format="date"),
     *             @OA\Property(property="shift", type="string"),
     *             @OA\Property(property="user_notes", type="string")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Updated successfully.")
     * )
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'date' => 'nullable|date|after_or_equal:today',
            'shift' => 'nullable|string',
            'user_notes' => 'nullable|string'
        ]);

        $result = $this->availabilityRepo->updateAvailability($id, $request->all());

        if (!$result['status']) {
            return $this->errorResponse($result['message'], null, $result['code'] ?? 422);
        }

        return $this->successResponse($result, 'Availability updated successfully.');
    }

    /**
     * @OA\Get(
     *     path="/api/availabilities/delete/{id}",
     *     deprecated=true,
     *     summary="Old: delete a single day (use week/delete)",
     *     tags={"Availability"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Deleted successfully.")
     * )
     */
    public function destroy($id)
    {
        $result = $this->availabilityRepo->deleteAvailability($id);

        if (!$result['status']) {
            return $this->errorResponse($result['message'], null, $result['code'] ?? 422);
        }

        return $this->successResponse($result, 'Availability deleted successfully.');
    }

    /**
     * @OA\Get(
     *     path="/api/availabilities/week",
     *     summary="Open the weekly availability form",
     *     description="One Monday-Sunday availability per employee, the same every week. can_create = show Submit; can_update / can_delete = show Update and Delete. availability is null when nothing has been submitted yet.",
     *     tags={"Availability"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="availability is null and can_create is true when nothing has been submitted yet.",
     *         @OA\JsonContent(example={
     *             "status": "Success",
     *             "message": "Weekly availability fetched.",
     *             "data": {
     *                 "days": {"monday", "tuesday", "wednesday", "thursday", "friday", "saturday", "sunday"},
     *                 "shift_options": {
     *                     "day": {"9AM to 9PM Morning"},
     *                     "night": {"9PM to 9AM Night", "6PM to 6AM Night"}
     *                 },
     *                 "availability": {
     *                     "status": "pending",
     *                     "user_notes": "Can work anytime",
     *                     "admin_notes": null,
     *                     "shifts": {
     *                         {"day": "monday", "shift": "9AM to 9PM Morning", "period": "day"},
     *                         {"day": "tuesday", "shift": "9AM to 9PM Morning", "period": "day"},
     *                         {"day": "friday", "shift": "9PM to 9AM Night", "period": "night"},
     *                         {"day": "sunday", "shift": "6PM to 6AM Night", "period": "night"}
     *                     },
     *                     "updated_at": "2026-12-29 01:10:00"
     *                 },
     *                 "can_create": false,
     *                 "can_update": true,
     *                 "can_delete": true
     *             }
     *         })
     *     )
     * )
     */
    public function week()
    {
        $availability = $this->availabilityRepo->getWeekly(Auth::id());

        return $this->successResponse([
            'days'          => array_keys(WeeklyAvailability::DAYS),
            'shift_options' => $this->availabilityRepo->shiftOptions(),
            'availability'  => $availability,
            'can_create'    => $availability === null,
            'can_update'    => $availability !== null,
            'can_delete'    => $availability !== null,
        ], 'Weekly availability fetched.');
    }

    /**
     * @OA\Post(
     *     path="/api/availabilities/week/store",
     *     summary="Submit the weekly availability",
     *     description="Only once per employee: a second submit returns 422, use week/update instead. Days left out mean not available.",
     *     tags={"Availability"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"shifts"},
     *             @OA\Property(property="shifts", type="array", description="Every shift the employee can work. Empty array = not available all week.", @OA\Items(type="object",
     *                 required={"day", "shift"},
     *                 @OA\Property(property="day", type="string", enum={"monday", "tuesday", "wednesday", "thursday", "friday", "saturday", "sunday"}),
     *                 @OA\Property(property="shift", type="string", description="A name from shift_options")
     *             )),
     *             @OA\Property(property="user_notes", type="string", nullable=true),
     *             example={
     *                 "shifts": {
     *                     {"day": "monday", "shift": "9AM to 9PM Morning"},
     *                     {"day": "tuesday", "shift": "9AM to 9PM Morning"},
     *                     {"day": "friday", "shift": "9PM to 9AM Night"},
     *                     {"day": "sunday", "shift": "6PM to 6AM Night"}
     *                 },
     *                 "user_notes": "Can work anytime"
     *             }
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Submitted, waiting for approval.",
     *         @OA\JsonContent(example={
     *             "status": "Success",
     *             "message": "Weekly availability submitted successfully.",
     *             "data": {
     *                 "availability": {
     *                     "status": "pending",
     *                     "user_notes": "Can work anytime",
     *                     "admin_notes": null,
     *                     "shifts": {
     *                         {"day": "monday", "shift": "9AM to 9PM Morning", "period": "day"},
     *                         {"day": "tuesday", "shift": "9AM to 9PM Morning", "period": "day"},
     *                         {"day": "friday", "shift": "9PM to 9AM Night", "period": "night"},
     *                         {"day": "sunday", "shift": "6PM to 6AM Night", "period": "night"}
     *                     },
     *                     "updated_at": "2026-12-29 01:10:00"
     *                 }
     *             }
     *         })
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Already submitted.",
     *         @OA\JsonContent(example={
     *             "status": "Error",
     *             "message": "You have already submitted your availability. Please update it instead.",
     *             "data": null
     *         })
     *     )
     * )
     */
    public function storeWeek(Request $request)
    {
        [$shifts, $attributes] = $this->validatedWeek($request);

        if (! $this->availabilityRepo->createWeekly(Auth::id(), $shifts, $attributes)) {
            return $this->errorResponse('You have already submitted your availability. Please update it instead.', null, 422);
        }

        return $this->successResponse(
            ['availability' => $this->availabilityRepo->getWeekly(Auth::id())],
            'Weekly availability submitted successfully.'
        );
    }

    /**
     * @OA\Post(
     *     path="/api/availabilities/week/update",
     *     summary="Update the weekly availability",
     *     description="Same body as week/store. Replaces all shifts and sends the availability back for approval.",
     *     tags={"Availability"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"shifts"},
     *             @OA\Property(property="shifts", type="array", description="Every shift the employee can work. Empty array = not available all week.", @OA\Items(type="object",
     *                 required={"day", "shift"},
     *                 @OA\Property(property="day", type="string", enum={"monday", "tuesday", "wednesday", "thursday", "friday", "saturday", "sunday"}),
     *                 @OA\Property(property="shift", type="string", description="A name from shift_options")
     *             )),
     *             @OA\Property(property="user_notes", type="string", nullable=true),
     *             example={
     *                 "shifts": {
     *                     {"day": "monday", "shift": "9AM to 9PM Morning"},
     *                     {"day": "wednesday", "shift": "6PM to 6AM Night"}
     *                 },
     *                 "user_notes": "Schedule changed"
     *             }
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Updated, waiting for approval.",
     *         @OA\JsonContent(example={
     *             "status": "Success",
     *             "message": "Weekly availability updated successfully.",
     *             "data": {
     *                 "availability": {
     *                     "status": "pending",
     *                     "user_notes": "Schedule changed",
     *                     "admin_notes": null,
     *                     "shifts": {
     *                         {"day": "monday", "shift": "9AM to 9PM Morning", "period": "day"},
     *                         {"day": "wednesday", "shift": "6PM to 6AM Night", "period": "night"}
     *                     },
     *                     "updated_at": "2026-12-29 01:10:00"
     *                 }
     *             }
     *         })
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Nothing submitted yet.",
     *         @OA\JsonContent(example={
     *             "status": "Error",
     *             "message": "No availability found. Please submit it first.",
     *             "data": null
     *         })
     *     )
     * )
     */
    public function updateWeek(Request $request)
    {
        [$shifts, $attributes] = $this->validatedWeek($request);

        if (! $this->availabilityRepo->updateWeekly(Auth::id(), $shifts, $attributes)) {
            return $this->errorResponse('No availability found. Please submit it first.', null, 422);
        }

        return $this->successResponse(
            ['availability' => $this->availabilityRepo->getWeekly(Auth::id())],
            'Weekly availability updated successfully.'
        );
    }

    /**
     * @OA\Post(
     *     path="/api/availabilities/week/delete",
     *     summary="Delete the weekly availability",
     *     description="No body needed. Afterwards the availability can be submitted again with week/store.",
     *     tags={"Availability"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Deleted.",
     *         @OA\JsonContent(example={
     *             "status": "Success",
     *             "message": "Weekly availability deleted successfully.",
     *             "data": null
     *         })
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Nothing submitted yet.",
     *         @OA\JsonContent(example={
     *             "status": "Error",
     *             "message": "No availability found.",
     *             "data": null
     *         })
     *     )
     * )
     */
    public function destroyWeek()
    {
        if (! $this->availabilityRepo->deleteWeekly(Auth::id())) {
            return $this->errorResponse('No availability found.', null, 422);
        }

        return $this->successResponse(null, 'Weekly availability deleted successfully.');
    }

    private function validatedWeek(Request $request): array
    {
        $data = $request->validate([
            'shifts'         => 'present|array',
            'shifts.*.day'   => ['required', Rule::in(array_keys(WeeklyAvailability::DAYS))],
            'shifts.*.shift' => 'required|string|max:255',
            'user_notes'     => 'nullable|string|max:2000',
        ]);

        $shifts = [];
        foreach ($data['shifts'] as $item) {
            $shifts[$item['day']][] = $item['shift'];
        }

        return [$shifts, ['status' => 'pending', 'user_notes' => $data['user_notes'] ?? null]];
    }
}
