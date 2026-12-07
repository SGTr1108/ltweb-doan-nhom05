<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Middleware\PreserveProductSearchKeyword;
use Closure;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use RuntimeException;

class ProductSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function validationData(): array
    {
        $query = $this->query();
        $keyword = $this->attributes->get(PreserveProductSearchKeyword::ATTRIBUTE, $query['q'] ?? null);
        $query['q'] = $keyword;

        if (is_string($keyword) && mb_check_encoding($keyword, 'UTF-8')) {
            $normalized = preg_replace('/\s+/u', ' ', $keyword);
            if ($normalized === null) {
                throw new RuntimeException('Could not normalize the product search keyword.');
            }

            $normalized = trim($normalized, ' ');
            $query['q'] = $normalized === '' ? null : $normalized;
        }

        return $query;
    }

    public function rules(): array
    {
        return [
            'q' => [
                'bail',
                'nullable',
                'string',
                function (string $attribute, string $value, Closure $fail): void {
                    if (! mb_check_encoding($value, 'UTF-8')) {
                        $fail('Từ khóa tìm kiếm phải là chuỗi UTF-8 hợp lệ.');

                        return;
                    }

                    if (mb_strlen($value, 'UTF-8') > 100) {
                        $fail('Từ khóa tìm kiếm không được vượt quá 100 ký tự.');

                        return;
                    }

                    $hasContent = preg_match('/[^\p{M}\s]/u', $value);
                    if ($hasContent === false) {
                        throw new RuntimeException('Could not validate the product search keyword.');
                    }
                    if ($hasContent === 0) {
                        $fail('Từ khóa tìm kiếm phải có nội dung sau khi bỏ dấu tổ hợp.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return ['q.string' => 'Từ khóa tìm kiếm phải là một chuỗi ký tự.'];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->view('catalog.index', [
            'searchQuery' => '',
            'searchError' => $validator->errors()->first('q'),
        ], 422));
    }
}
