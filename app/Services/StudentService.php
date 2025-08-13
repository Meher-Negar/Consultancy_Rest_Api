<?php

namespace App\Services;

use App\Models\Student;
use App\Helpers\ResponseHelper;
use App\Http\Resources\StudentResource;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class StudentService
{


    /**
     * Get a specific student by ID
     */
    public function getStudentById($id)
    {
        try {
            $student = Student::with('counsellor')->findOrFail($id);
            return ResponseHelper::success('Student retrieved successfully', new StudentResource($student));
        } catch (ModelNotFoundException $e) {
            return ResponseHelper::error('Student not found', 404);
        } catch (\Exception $e) {
            return ResponseHelper::error('Failed to retrieve student: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Create a new student
     */
    public function createStudent(array $data)
    {
        try {
            $user = Auth::user();
            // ** If the user is a counsellor, set the counsellor_id to the user's id
            if ($user->hasRole('counsellor')) {
                $data['counsellor_id'] = $user->id;
            }
            // ** Create the student
            $student = Student::create($data);
            $student->load('counsellor');
            return ResponseHelper::success(
                message: 'Student created successfully',
                status: 201,
                data: [
                    'student_id' => $student->id,
                ]
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error('Validation failed', 422, $e->errors());
        } catch (\Exception $e) {
            return ResponseHelper::error('Failed to create student: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Update an existing student
     */
    public function updateStudent($id, array $data)
    {
        try {
            $student = Student::findOrFail($id);
            $student->update($data);
            // $student->load('counsellor');
            return ResponseHelper::success(
                message: 'Student updated successfully',
                status: 200,
                data: [
                    'student_id' => $student->id,
                ]
            );
        } catch (ModelNotFoundException $e) {
            return ResponseHelper::error('Student not found', 404);
        } catch (\Exception $e) {
            return ResponseHelper::error('Failed to update student: ' . $e->getMessage(), 500);
        }
    }


    /**
     * Delete a student
     */
    public function deleteStudent($id)
    {
        try {
            $student = Student::findOrFail($id);
            $student->delete();
            return ResponseHelper::success('Student deleted successfully');
        } catch (ModelNotFoundException $e) {
            return ResponseHelper::error('Student not found', 404);
        } catch (\Exception $e) {
            return ResponseHelper::error('Failed to delete student: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Validate student data
     */
    private function validateStudentData(array $data, $studentId = null)
    {
        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:20',
            'academic_result' => 'nullable|string|max:255',
            'english_level' => 'nullable|string|max:50',
            'destination' => 'nullable|string|max:255',
            'comment' => 'nullable|string',
            'remarks' => 'nullable|string',
            'interest' => 'nullable|string',
            'status' => 'nullable|boolean',
            'priority' => 'nullable|string|max:50',
            'counsellor_id' => 'nullable|exists:users,id',
        ];
        if ($studentId) {
            $rules['email'] = 'required|email|max:255|unique:students,email,' . $studentId;
        } else {
            $rules['email'] = 'required|email|max:255|unique:students,email';
        }
        $validator = \Validator::make($data, $rules);
        if ($validator->fails()) {
            throw new ValidationException($validator);
        }
    }
}
