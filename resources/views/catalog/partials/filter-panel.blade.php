@php
    $filterLabels = [
        'danh_muc' => 'Danh mục',
        'hoc_phan' => 'Học phần',
        'gia_min' => 'Giá từ',
        'gia_max' => 'Giá đến',
    ];
    $keywordQuery = ($searchQuery === '' ? [] : ['q' => $searchQuery]) + $sortQuery;
@endphp

<section class="card p-3 mb-4" aria-labelledby="catalog-filter-heading">
    <h2 id="catalog-filter-heading" class="h5 mb-3">Bộ lọc sản phẩm</h2>
    <form action="{{ route('catalog.index') }}" method="GET">
        @if($searchQuery !== '')
            <input type="hidden" name="q" value="{{ $searchQuery }}">
        @endif

        <div class="row g-3">
            @foreach($filterLabels as $field => $label)
                @php
                    $id = 'catalog-'.$field;
                    $error = isset($filterErrors) ? $filterErrors->first($field) : '';
                    $selected = $catalogFilters[$field] ?? '';
                @endphp
                <div class="col-12 col-sm-6 col-lg-3">
                    <label for="{{ $id }}" class="form-label">{{ $label }}</label>
                    @if($field === 'danh_muc' || $field === 'hoc_phan')
                        <select id="{{ $id }}" name="{{ $field }}" @class(['form-select', 'is-invalid' => $error !== ''])
                                @if($error !== '') aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
                            <option value="">Tất cả</option>
                            @if($field === 'danh_muc')
                                @foreach($catalogCategories as $category)
                                    <option value="{{ $category->id }}" @selected($selected === (int) $category->id)>{{ $category->ten }}</option>
                                @endforeach
                            @else
                                @foreach($catalogCourses as $course)
                                    <option value="{{ $course->ma_hoc_phan }}" @selected($selected === $course->ma_hoc_phan)>{{ $course->ma_hoc_phan }} – {{ $course->ten }}</option>
                                @endforeach
                            @endif
                        </select>
                    @else
                        <input id="{{ $id }}" name="{{ $field }}" type="text" inputmode="numeric" value="{{ $selected }}"
                               @class(['form-control', 'is-invalid' => $error !== ''])
                               @if($error !== '') aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
                    @endif
                    @if($error !== '')
                        <p id="{{ $id }}-error" class="invalid-feedback">{{ $error }}</p>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="d-flex flex-wrap gap-2 mt-3">
            <label for="catalog-sort" class="align-self-center">Sắp xếp</label>
            <select class="form-select w-auto" id="catalog-sort" name="sort"
                    @if(isset($filterErrors) && $filterErrors->has('sort')) aria-invalid="true" aria-describedby="catalog-sort-error" @endif>
                <option value="">Mới nhất</option>
                <option value="old" @selected(isset($sortQuery['sort']))>Cũ nhất</option>
            </select>
            <button type="submit" class="btn btn-primary">Áp dụng bộ lọc</button>
            @if($catalogFilters !== [])
                <a class="btn btn-outline-primary" href="{{ route('catalog.index', $keywordQuery) }}">Xóa bộ lọc</a>
            @endif
        </div>
        @foreach(['sort', 'page'] as $field)
            @if(isset($filterErrors) && $filterErrors->has($field))
                <p class="text-danger mt-2" role="alert" id="catalog-{{ $field }}-error">{{ $filterErrors->first($field) }}</p>
            @endif
        @endforeach
    </form>

    @if($catalogFilters !== [])
        <ul class="list-unstyled d-flex flex-wrap gap-2 mt-3 mb-0">
            @if(isset($catalogFilters['gia_min']) || isset($catalogFilters['gia_max']))
                <li>
                    <a class="btn btn-sm btn-outline-secondary"
                       href="{{ route('catalog.index', $keywordQuery + \Illuminate\Support\Arr::except($catalogFilters, ['gia_min', 'gia_max'])) }}">
                        Xóa khoảng giá
                    </a>
                </li>
            @endif
            @foreach($catalogFilters as $field => $value)
                <li>
                    <a class="btn btn-sm btn-outline-secondary"
                       href="{{ route('catalog.index', $keywordQuery + \Illuminate\Support\Arr::except($catalogFilters, [$field])) }}">
                        Xóa lọc {{ $filterLabels[$field] }}
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</section>
