<?php

namespace App\Http\Controllers\Core;

use App\Http\Controllers\Controller;
use App\Http\Requests\Core\ProgramRequest;
use App\Models\Core\Program;
use DomainException;

class ProgramController extends Controller
{
    public function index()
    {
        return $this->Success(Program::orderBy('code')->get());
    }

    public function store(ProgramRequest $request)
    {
        return $this->Created(Program::create($request->validated()), 'Program created!');
    }

    public function show(Program $program)
    {
        return $this->Success($program->load('subjects'));
    }

    public function update(ProgramRequest $request, Program $program)
    {
        $program->update($request->validated());

        return $this->Success($program, 'Program updated!');
    }

    public function destroy(Program $program)
    {
        if ($program->students()->exists() || $program->subjects()->exists() || $program->sections()->exists()) {
            throw new DomainException('This program still has students, subjects, or sections.');
        }

        $program->delete();

        return $this->Success([], 'Program deleted!');
    }
}