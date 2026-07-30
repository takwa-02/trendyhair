<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class CustomFormRequest extends FormRequest
{
    protected function failedValidation(Validator $validator)
    {
        $errors = $validator->errors()->messages();
        // Custom JSON response with additional information
        $arr = array();
        $errors_data = [];
        $messages = $errors;
        $mainMessage = null;
        foreach ($messages as $key => $row) {
            $errors_data['fieldname'] = $key;
            $errors_data['message'] = $row[0];
            $arr[] = $errors_data;

            if (!isset($mainMessage)) {
                $mainMessage = $row[0];
            }
        }

        // Throw HttpResponseException with custom JSON response
        throw new HttpResponseException(
            response()->json(['status' => false, 'statusCode' => 422, 'message' => $mainMessage, 'items' => $arr], 200)
        );
    }
}
