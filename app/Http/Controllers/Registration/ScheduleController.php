<?php

namespace App\Http\Controllers\Registration;

use App\Http\Controllers\Controller;
use App\Http\Requests\Registration\ScheduleRequest;
use App\Models\Registration\Schedule;
use App\Models\Registration\SectionSubject;
use DomainException;

class ScheduleController extends Controller
{
    public function index(SectionSubject $sectionSubject)
    {
        return $this->Success($sectionSubject->schedules()->orderBy('day_of_week')->orderBy('start_time')->get());
    }

    public function store(ScheduleRequest $request, SectionSubject $sectionSubject)
    {
        $data = $this->withSeconds($request->validated());

        $this->assertNoConflict($sectionSubject, $data);

        return $this->Created($sectionSubject->schedules()->create($data), 'Schedule added!');
    }

    public function update(ScheduleRequest $request, Schedule $schedule)
    {
        $data = $this->withSeconds($request->validated());

        $this->assertNoConflict($schedule->sectionSubject, $data, $schedule);

        $schedule->update($data);

        return $this->Success($schedule, 'Schedule updated!');
    }

    public function destroy(Schedule $schedule)
    {
        $schedule->delete();

        return $this->Success([], 'Schedule deleted!');
    }

    private function assertNoConflict(SectionSubject $offering, array $data, ?Schedule $ignore = null): void
    {
        $overlapping = fn($q) => $q
            ->where('day_of_week', $data['day_of_week'])
            ->where('start_time', '<', $data['end_time'])
            ->where('end_time', '>', $data['start_time'])
            ->when($ignore, fn($w) => $w->where('id', '!=', $ignore->id));

        $sectionBusy = Schedule::query()
            ->whereHas('sectionSubject', fn($q) => $q
                ->where('section_id', $offering->section_id)
                ->where('term_id', $offering->term_id))
            ->where($overlapping)
            ->exists();

        if ($sectionBusy) {
            throw new DomainException('This section already has a class at that time.');
        }

        if ($offering->staff_id) {
            $teacherBusy = Schedule::query()
                ->whereHas('sectionSubject', fn($q) => $q
                    ->where('staff_id', $offering->staff_id)
                    ->where('term_id', $offering->term_id))
                ->where($overlapping)
                ->exists();

            if ($teacherBusy) {
                throw new DomainException('The assigned teacher already has a class at that time.');
            }
        }
    }

    private function withSeconds(array $data): array
    {
        $data['start_time'] .= ':00';
        $data['end_time'] .= ':00';

        return $data;
    }
}