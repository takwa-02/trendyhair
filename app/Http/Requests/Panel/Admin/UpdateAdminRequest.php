<?php

namespace App\Http\Requests\Panel\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAdminRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        $id = request()->route('id');
        $rules = [
            'name' => 'required|unique:admins,name,' . request()->route('id') . ',id,deleted_at,NULL',
            'email' => 'required|email|unique:admins,email,' . request()->route('id') . ',id,deleted_at,NULL',
            'phone' => 'required|unique:admins,phone,' . request()->route('id') . ',id,deleted_at,NULL',
            'logo' => 'nullable|image|max:10240',
            'password' => 'nullable|min:8',
            // 'password' => 'nullable|min:8|regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$/',
        ];
        if (!isset($id)) {
            $rules[] = ['password' => 'required|min:8|regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$/'];
        }
        return $rules;
    }

    public function messages()
    {
        return [
            'name.required' => 'The name field is required.',
            'name.unique' => 'The name has already been taken.',
            'email.required' => 'The email field is required.',
            'email.email' => 'Please enter a valid email address.',
            'email.unique' => 'The email has already been taken.',
            'password.required' => 'The password field is required.',
            'password.min' => 'The password must be at least :min characters.',
            'password.regex' => 'The password must contain at least one lowercase letter, one uppercase letter, and one digit.',
        ];
    }
}
