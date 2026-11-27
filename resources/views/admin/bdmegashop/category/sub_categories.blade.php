@extends('adminpanel')
@section('admincontent')
@php
    $editing = !empty($sub_category_data);
    $formStatus = old('status', $editing ? (int) $sub_category_data->status : 0);
    $selectedCategory = old('category_id', $editing ? $sub_category_data->category_id : request('category'));
    $filterCategory = $categories->firstWhere('id', (int) request('category'));
@endphp
<div class="container-fluid">

    <!-- Page header -->
    <div class="my-4 page-header-breadcrumb d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
            <h1 class="page-title fw-bold fs-20 mb-1">Sub Categories</h1>
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ url('dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="{{ url('product-categories') }}">Categories</a></li>
                <li class="breadcrumb-item active" aria-current="page">Sub Categories</li>
            </ol>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-light text-muted border fs-12 fw-medium px-3 py-2">
                {{ number_format($active_sub_categories) }} active / {{ number_format($total_sub_categories) }} total
            </span>
            <a href="{{ url('product-categories') }}" class="btn btn-primary-light btn-wave">
                <i class="ri-folders-line me-1 align-middle"></i>Manage Categories
            </a>
        </div>
    </div>

    @if ($categories->isEmpty())
        <div class="alert alert-warning d-flex align-items-center gap-2">
            <i class="ri-error-warning-line fs-18"></i>
            <div>You need at least one category before adding sub categories.
                <a href="{{ url('product-categories') }}" class="fw-semibold">Create a category</a></div>
        </div>
    @endif

    <div class="row g-3 mb-4">
        <!-- Form -->
        <div class="col-xl-4">
            <div class="card custom-card bms-card mb-0">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <div class="card-title mb-0">{{ $editing ? 'Edit Sub Category' : 'Add New Sub Category' }}</div>
                        <span class="text-muted fs-12">{{ $editing ? 'Update the details below' : 'Attach it to a parent category' }}</span>
                    </div>
                    @if ($editing)
                        <a href="{{ url('product-sub-categories') }}" class="btn btn-sm btn-light"><i class="ri-add-line"></i> New</a>
                    @endif
                </div>
                <div class="card-body">
                    @if ($errors->any())
                        <div class="alert alert-danger py-2 fs-13">
                            <ul class="mb-0 ps-3">
                                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                            </ul>
                        </div>
                    @endif
                    <form action="{{ url('product-sub-category-store') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @if ($editing)
                            <input type="hidden" name="sub_category_id" value="{{ $sub_category_data->id }}">
                        @endif

                        <div class="mb-3">
                            <label class="form-label fw-semibold" for="category_id">Parent Category <span class="text-danger">*</span></label>
                            <select class="form-select @error('category_id') is-invalid @enderror" id="category_id" name="category_id" required>
                                <option value="">Select category</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}" {{ (string) $selectedCategory === (string) $cat->id ? 'selected' : '' }}>
                                        {{ $cat->title }}{{ $cat->status == 1 ? ' (inactive)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold" for="title">Sub Category Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('title') is-invalid @enderror" id="title" name="title"
                                   value="{{ old('title', $sub_category_data->title ?? '') }}" placeholder="e.g. T-Shirts" required maxlength="191">
                            @if ($editing && $sub_category_data->slug)
                                <div class="form-text">Slug: <code>{{ $sub_category_data->slug }}</code></div>
                            @endif
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold" for="description">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3"
                                      placeholder="Short description (optional)">{{ old('description', $sub_category_data->description ?? '') }}</textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold" for="image">Image</label>
                            <div class="d-flex align-items-center gap-3">
                                <img id="image-preview" class="bms-thumb bms-thumb-lg {{ ($editing && $sub_category_data->image) ? '' : 'd-none' }}"
                                     src="{{ ($editing && $sub_category_data->image) ? asset('images/sub-category/' . $sub_category_data->image) : '' }}" alt="">
                                <input type="file" class="form-control @error('image') is-invalid @enderror" id="image" name="image"
                                       accept="image/png,image/jpeg,image/gif,image/svg+xml,image/webp">
                            </div>
                            <div class="form-text">JPG, PNG, GIF, SVG or WEBP · max 2 MB.</div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold d-block">Status</label>
                            <div class="btn-group w-100" role="group">
                                <input type="radio" class="btn-check" name="status" id="status-active" value="0" {{ $formStatus == 0 ? 'checked' : '' }}>
                                <label class="btn btn-outline-success" for="status-active"><i class="ri-checkbox-circle-line me-1"></i>Active</label>
                                <input type="radio" class="btn-check" name="status" id="status-inactive" value="1" {{ $formStatus == 1 ? 'checked' : '' }}>
                                <label class="btn btn-outline-danger" for="status-inactive"><i class="ri-close-circle-line me-1"></i>Inactive</label>
                            </div>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary flex-fill" {{ $categories->isEmpty() ? 'disabled' : '' }}>
                                <i class="ri-save-3-line me-1"></i>{{ $editing ? 'Update Sub Category' : 'Save Sub Category' }}
                            </button>
                            @if ($editing)
                                <a href="{{ url('product-sub-categories') }}" class="btn btn-light">Cancel</a>
                            @endif
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- List -->
        <div class="col-xl-8">
            <div class="card custom-card bms-card mb-0">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <div class="card-title mb-0">
                            {{ $filterCategory ? 'Sub Categories of "' . $filterCategory->title . '"' : 'All Sub Categories' }}
                        </div>
                        <span class="text-muted fs-12">{{ $sub_categories->total() }} found</span>
                    </div>
                    <form method="GET" action="{{ url('product-sub-categories') }}" class="d-flex flex-wrap gap-2">
                        <input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search name..." style="min-width: 160px;">
                        <select name="category" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                            <option value="">All categories</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}" {{ (string) request('category') === (string) $cat->id ? 'selected' : '' }}>{{ $cat->title }}</option>
                            @endforeach
                        </select>
                        <select name="status" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                            <option value="">All status</option>
                            <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>Active</option>
                            <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Inactive</option>
                        </select>
                        <button class="btn btn-sm btn-primary" type="submit"><i class="ri-search-line"></i></button>
                        @if (request()->hasAny(['search', 'status', 'category']))
                            <a href="{{ url('product-sub-categories') }}" class="btn btn-sm btn-light">Reset</a>
                        @endif
                    </form>
                </div>
                <div class="card-body p-0">
                    @if ($sub_categories->isEmpty())
                        <div class="bms-empty"><i class="ri-node-tree"></i>No sub categories found.</div>
                    @else
                    <div class="table-responsive">
                        <table class="table bms-table mb-0">
                            <thead>
                                <tr>
                                    <th class="ps-4">Sub Category</th>
                                    <th>Parent Category</th>
                                    <th class="text-center">Products</th>
                                    <th>Status</th>
                                    <th class="pe-4 text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($sub_categories as $sub)
                                <tr class="{{ $editing && $sub_category_data->id == $sub->id ? 'table-primary' : '' }}">
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center gap-3">
                                            @if ($sub->image)
                                                <img src="{{ asset('images/sub-category/' . $sub->image) }}" class="bms-thumb" alt="">
                                            @else
                                                <span class="bms-thumb d-grid text-secondary bg-secondary-transparent fw-bold">
                                                    <span class="m-auto">{{ strtoupper(mb_substr($sub->title ?? '?', 0, 1)) }}</span>
                                                </span>
                                            @endif
                                            <div class="lh-sm" style="max-width: 240px;">
                                                <div class="fw-semibold text-truncate">{{ $sub->title }}</div>
                                                <div class="text-muted fs-12 text-truncate">{{ $sub->description ? \Illuminate\Support\Str::limit(strip_tags($sub->description), 45) : $sub->slug }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        @if ($sub->category)
                                            <a href="{{ url('product-sub-categories?category=' . $sub->category_id) }}" class="badge bg-primary-transparent fs-12">
                                                <i class="ri-folder-line me-1"></i>{{ $sub->category->title }}
                                            </a>
                                        @else
                                            <span class="badge bg-danger-transparent">Missing category</span>
                                        @endif
                                    </td>
                                    <td class="text-center"><span class="badge bg-light text-dark fs-12">{{ $sub->products_count }}</span></td>
                                    <td>
                                        <div class="form-check form-switch mb-0 d-flex align-items-center gap-2">
                                            <input class="form-check-input bms-status-toggle" type="checkbox" role="switch"
                                                   data-id="{{ $sub->id }}" {{ $sub->status == 0 ? 'checked' : '' }}>
                                            <span class="bms-status-label fs-12 fw-semibold {{ $sub->status == 0 ? 'text-success' : 'text-danger' }}">
                                                {{ $sub->status == 0 ? 'Active' : 'Inactive' }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="pe-4 text-end">
                                        <div class="btn-list d-inline-flex gap-1">
                                            <a href="{{ url('product-sub-categories/' . $sub->id) }}" class="btn btn-sm btn-icon btn-primary-light" title="Edit">
                                                <i class="ri-pencil-line"></i>
                                            </a>
                                            <form action="{{ url('product-sub-category-delete') }}" method="POST" class="d-inline bms-delete-form"
                                                  data-name="{{ $sub->title }}">
                                                @csrf
                                                <input type="hidden" name="id" value="{{ $sub->id }}">
                                                <button type="submit" class="btn btn-sm btn-icon btn-danger-light"
                                                        title="{{ $sub->products_count ? 'Has products: deactivate instead' : 'Delete' }}"
                                                        {{ $sub->products_count ? 'disabled' : '' }}>
                                                    <i class="ri-delete-bin-line"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif
                </div>
                @if ($sub_categories->hasPages())
                    <div class="card-footer d-flex justify-content-end">
                        {{ $sub_categories->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@include('admin.bdmegashop.category.partials.scripts', ['statusUrl' => url('product-sub-category-status-change')])
@endpush
