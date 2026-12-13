<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Middleware\PreserveProductSearchKeyword;
use App\Models\DanhMuc;
use App\Models\HocPhan;
use App\Services\ProductCatalogService;
use Closure;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Arr;
use RuntimeException;

class ProductSearchRequest extends FormRequest
{
    private const MAX_INTEGER = '9223372036854775807';

    private array $filters = [];

    private ?int $courseId = null;

    public function authorize(): bool
    {
        return true;
    }

    public function validationData(): array
    {
        $query = $this->query();
        $originalFilters = $this->attributes->get(PreserveProductSearchKeyword::FILTERS_ATTRIBUTE, []);
        foreach (PreserveProductSearchKeyword::FILTER_FIELDS as $field) {
            if ($field === 'page' && ! array_key_exists('page', $query)) {
                continue;
            }
            $value = $originalFilters[$field] ?? $query[$field] ?? null;
            if (is_string($value) && mb_check_encoding($value, 'UTF-8')) {
                $value = preg_replace('/\A\s+|(?<!\s)\s+\z/u', '', $value)
                    ?? throw new RuntimeException('Could not trim the catalog filter.');
            }
            $query[$field] = $value === '' ? null : $value;
        }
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
            'sort' => ['bail', 'nullable', 'string', 'in:old'],
            'page' => ['bail', 'sometimes', 'required', 'string', 'regex:/\A[1-9][0-9]*\z/', 'integer', 'max:'.intdiv(PHP_INT_MAX, 12)],
            'danh_muc' => ['bail', 'nullable', 'string', $this->integerFilter('Danh mục')],
            'gia_min' => ['bail', 'nullable', 'string', $this->integerFilter('Giá từ')],
            'gia_max' => ['bail', 'nullable', 'string', $this->integerFilter('Giá đến')],
            'hoc_phan' => ['bail', 'nullable', 'string', function (string $field, string $value, Closure $fail): void {
                if (! mb_check_encoding($value, 'UTF-8') || mb_strlen($value, 'UTF-8') > 30) {
                    $fail('Mã học phần phải là chuỗi UTF-8 hợp lệ và không vượt quá 30 ký tự.');

                    return;
                }

                $courses = HocPhan::hoatDong();
                if ($courses->getConnection()->getDriverName() === 'sqlite') {
                    $courses->whereRaw('ma_hoc_phan = ? COLLATE NOCASE', [$value]);
                } else {
                    $courses->where('ma_hoc_phan', $value);
                }
                $course = $courses->first(['id', 'ma_hoc_phan']);
                if ($course === null || mb_strtolower($course->ma_hoc_phan, 'UTF-8') !== mb_strtolower($value, 'UTF-8')) {
                    $fail('Học phần không tồn tại hoặc không còn hoạt động.');

                    return;
                }

                $this->courseId = (int) $course->id;
                $this->filters[$field] = $course->ma_hoc_phan;
            }],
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
        return [
            'sort.*' => 'Thứ tự sắp xếp không hợp lệ.',
            'page.*' => 'Số trang phải là số nguyên dương trong giới hạn cho phép.',
            'q.string' => 'Từ khóa tìm kiếm phải là một chuỗi ký tự.',
            'danh_muc.string' => 'Danh mục phải là một ID.',
            'hoc_phan.string' => 'Mã học phần phải là một chuỗi ký tự.',
            'gia_min.string' => 'Giá từ phải là một số nguyên VND.',
            'gia_max.string' => 'Giá đến phải là một số nguyên VND.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            $errors = $validator->errors();
            $originalFilters = $this->attributes->get(PreserveProductSearchKeyword::FILTERS_ATTRIBUTE, []);
            $labels = [
                'sort' => 'Thứ tự',
                'page' => 'Trang',
                'q' => 'Từ khóa',
                'danh_muc' => 'Danh mục',
                'hoc_phan' => 'Mã học phần',
                'gia_min' => 'Giá từ',
                'gia_max' => 'Giá đến',
            ];
            foreach ($labels as $field => $label) {
                $value = $originalFilters[$field] ?? $validator->getData()[$field] ?? null;
                // Laravel can skip non-implicit rules when native trim() treats a NUL string as blank.
                // Reject Unicode control characters, except whitespace accepted by normalization.
                if (! $errors->has($field) && is_string($value)
                    && preg_match('/[^\P{Cc}\s]/u', $value) === 1) {
                    $errors->add($field, $label.' không được chứa ký tự điều khiển.');
                }
            }

            if (isset($this->filters['gia_min'], $this->filters['gia_max'])
                && ! $errors->hasAny(['gia_min', 'gia_max'])
                && $this->filters['gia_min'] > $this->filters['gia_max']) {
                $errors->add('gia_max', 'Giá đến phải lớn hơn hoặc bằng giá từ.');
            }
        }];
    }

    public function filterQuery(): array
    {
        return $this->filters;
    }

    public function productFilters(): array
    {
        $filters = Arr::except($this->filters, ['hoc_phan']);
        if ($this->courseId !== null) {
            $filters['hoc_phan_id'] = $this->courseId;
        }

        return $filters;
    }

    private function integerFilter(string $label): Closure
    {
        return function (string $field, string $value, Closure $fail) use ($label): void {
            // An ASCII-only match also rejects invalid UTF-8, without decoding the input.
            if (preg_match('/\A[0-9]+\z/', $value) !== 1) {
                $fail($label.' phải là số nguyên chỉ gồm các chữ số từ 0 đến 9.');

                return;
            }

            $digits = ltrim($value, '0');
            $length = strlen($digits);
            if ($length > strlen(self::MAX_INTEGER)
                || ($length === strlen(self::MAX_INTEGER) && strcmp($digits, self::MAX_INTEGER) > 0)) {
                $fail($label.' vượt quá giới hạn cho phép.');

                return;
            }

            if ($field === 'danh_muc') {
                if ($digits === '') {
                    $fail('Danh mục phải là một ID nguyên dương.');

                    return;
                }
                if (! DanhMuc::hoatDong()->whereKey((int) $digits)->exists()) {
                    $fail('Danh mục không tồn tại hoặc không còn hoạt động.');

                    return;
                }
            }

            $this->filters[$field] = (int) $digits;
        };
    }

    protected function failedValidation(Validator $validator): void
    {
        if ($this->is('api/v1/*')) {
            throw new \Illuminate\Validation\ValidationException($validator);
        }

        $errors = $validator->errors();
        throw new HttpResponseException(response()->view('catalog.index', [
            'searchQuery' => $errors->has('q') ? '' : ($validator->getData()['q'] ?? ''),
            'searchError' => $errors->has('q') ? $errors->first('q') : null,
            'catalogFilters' => Arr::except($this->filters, $errors->keys()),
            'sortQuery' => $errors->has('sort') ? [] : array_filter(['sort' => $validator->getData()['sort']]),
            'filterErrors' => $errors,
        ] + app(ProductCatalogService::class)->filterOptions(), 422));
    }
}
