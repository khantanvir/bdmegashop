@extends('adminpanel')
@section('admincontent')
@php
    $editing = !empty($category_data);
    $formStatus = old('status', $editing ? (int) $category_data->status : 0);
@endphp
<div class="container-fluid">

    <!-- Page header -->
    <div class="my-4 page-header-breadcrumb d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
            <h1 class="page-title fw-bold fs-20 mb-1">Categories</h1>
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ url('dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="{{ url('all-products') }}">Products</a></li>
                <li class="breadcrumb-item active" aria-current="page">Categories</li>
            </ol>
        </div>
        <a href="{{ url('product-sub-categories') }}" class="btn btn-primary-light btn-wave">
            <i class="ri-node-tree me-1 align-middle"></i>Manage Sub Categories
        </a>
    </div>

    <!-- Stats -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card custom-card bms-card bms-kpi mb-0">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <div class="bms-kpi-label mb-1">Total Categories</div>
                        <div class="bms-kpi-value">{{ number_format($total_categories) }}</div>
                    </div>
                    <span class="bms-kpi-icon bg-primary-transparent text-primary"><i class="ri-folders-line"></i></span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card custom-card bms-card bms-kpi mb-0">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <div class="bms-kpi-label mb-1">Active</div>
                        <div class="bms-kpi-value">{{ number_format($active_categories) }}</div>
                    </div>
                    <span class="bms-kpi-icon bg-success-transparent text-success"><i class="ri-checkbox-circle-line"></i></span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card custom-card bms-card bms-kpi mb-0">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <div class="bms-kpi-label mb-1">Inactive</div>
                        <div class="bms-kpi-value">{{ number_format($inactive_categories) }}</div>
                    </div>
                    <span class="bms-kpi-icon bg-danger-transparent text-danger"><i class="ri-close-circle-line"></i></span>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <!-- Form -->
        <div class="col-xl-4">
            <div class="card custom-card bms-card mb-0 bms-sticky-form">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <div class="card-title mb-0">{{ $editing ? 'Edit Category' : 'Add New Category' }}</div>
                        <span class="text-muted fs-12">{{ $editing ? 'Update the details below' : 'Create a top-level product category' }}</span>
                    </div>
                    @if ($editing)
                        <a href="{{ url('product-categories') }}" class="btn btn-sm btn-light"><i class="ri-add-line"></i> New</a>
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
                    <form action="{{ url('product-category-store') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @if ($editing)
                            <input type="hidden" name="category_id" value="{{ $category_data->id }}">
                        @endif

                        <div class="mb-3">
                            <label class="form-label fw-semibold" for="title">Category Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('title') is-invalid @enderror" id="title" name="title"
                                   value="{{ old('title', $category_data->title ?? '') }}" placeholder="e.g. Men's Fashion" required maxlength="191">
                            @if ($editing && $category_data->slug)
                                <div class="form-text">Slug: <code>{{ $category_data->slug }}</code></div>
                            @endif
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold" for="description">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3"
                                      placeholder="Short description (optional)">{{ old('description', $category_data->description ?? '') }}</textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold" for="image">Image</label>
                            <div class="d-flex align-items-center gap-3">
                                <img id="image-preview" class="bms-thumb bms-thumb-lg {{ ($editing && $category_data->image) ? '' : 'd-none' }}"
                                     src="{{ ($editing && $category_data->image) ? asset('images/category/' . $category_data->image) : '' }}" alt="">
                                <input type="file" class="form-control @error('image') is-invalid @enderror" id="image" name="image"
                                       accept="image/png,image/jpeg,image/gif,image/svg+xml,image/webp">
                            </div>
                            <div class="form-text">JPG, PNG, GIF, SVG or WEBP · max 2 MB. Square images look best.</div>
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
                            <button type="submit" class="btn btn-primary flex-fill">
                                <i class="ri-save-3-line me-1"></i>{{ $editing ? 'Update Category' : 'Save Category' }}
                            </button>
                            @if ($editing)
                                <a href="{{ url('product-categories') }}" class="btn btn-light">Cancel</a>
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
                        <div class="card-title mb-0">All Categories</div>
                        <span class="text-muted fs-12">{{ $categories->total() }} found</span>
                    </div>
                    <form method="GET" action="{{ url('product-categories') }}" class="d-flex flex-wrap gap-2">
                        <input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search name..." style="min-width: 180px;">
                        <select name="status" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                            <option value="">All status</option>
                            <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>Active</option>
                            <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Inactive</option>
                        </select>
                        <button class="btn btn-sm btn-primary" type="submit"><i class="ri-search-line"></i></button>
                        @if (request()->hasAny(['search', 'status']))
                            <a href="{{ url('product-categories') }}" class="btn btn-sm btn-light">Reset</a>
                        @endif
                    </form>
                </div>
                <div class="card-body p-0">
                    @if ($categories->isEmpty())
                        <div class="bms-empty"><i class="ri-folder-open-line"></i>No categories found.</div>
                    @else
                    <div class="table-responsive">
                        <table class="table bms-table mb-0">
                            <thead>
                                <tr>
                                    <th class="ps-4">Category</th>
                                    <th class="text-center">Sub Categories</th>
                                    <th class="text-center">Products</th>
                                    <th>Status</th>
                                    <th class="pe-4 text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($categories as $cat)
                                <tr class="{{ $editing && $category_data->id == $cat->id ? 'table-primary' : '' }}">
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center gap-3">
                                            @if ($cat->image)
                                                <img src="{{ asset('images/category/' . $cat->image) }}" class="bms-thumb" alt="">
                                            @else
                                                <span class="bms-thumb d-grid text-primary bg-primary-transparent fw-bold">
                                                    <span class="m-auto">{{ strtoupper(mb_substr($cat->title ?? '?', 0, 1)) }}</span>
                                                </span>
                                            @endif
                                            <div class="lh-sm" style="max-width: 260px;">
                                                <div class="fw-semibold text-truncate">{{ $cat->title }}</div>
                                                <div class="text-muted fs-12 text-truncate">{{ $cat->description ? \Illuminate\Support\Str::limit(strip_tags($cat->description), 50) : $cat->slug }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <a href="{{ url('product-sub-categories?category=' . $cat->id) }}" class="badge bg-info-transparent fs-12">
                                            {{ $cat->sub_categories_count }}
                                        </a>
                                    </td>
                                    <td class="text-center"><span class="badge bg-light text-dark fs-12">{{ $cat->products_count }}</span></td>
                                    <td>
                                        <div class="form-check form-switch mb-0 d-flex align-items-center gap-2">
                                            <input class="form-check-input bms-status-toggle" type="checkbox" role="switch"
                                                   data-id="{{ $cat->id }}" {{ $cat->status == 0 ? 'checked' : '' }}>
                                            <span class="bms-status-label fs-12 fw-semibold {{ $cat->status == 0 ? 'text-success' : 'text-danger' }}">
                                                {{ $cat->status == 0 ? 'Active' : 'Inactive' }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="pe-4 text-end">
                                        <div class="btn-list d-inline-flex gap-1">
                                            <a href="{{ url('product-sub-categories?category=' . $cat->id) }}" class="btn btn-sm btn-icon btn-info-light" title="View sub categories">
                                                <i class="ri-node-tree"></i>
                                            </a>
                                            <a href="{{ url('product-categories/' . $cat->id) }}" class="btn btn-sm btn-icon btn-primary-light" title="Edit">
                                                <i class="ri-pencil-line"></i>
                                            </a>
                                            <form action="{{ url('product-category-delete') }}" method="POST" class="d-inline bms-delete-form"
                                                  data-name="{{ $cat->title }}">
                                                @csrf
                                                <input type="hidden" name="id" value="{{ $cat->id }}">
                                                <button type="submit" class="btn btn-sm btn-icon btn-danger-light" title="Delete"
                                                        @if ($cat->products_count || $cat->sub_categories_count) disabled @endif>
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
                @if ($categories->hasPages())
                    <div class="card-footer d-flex justify-content-end">
                        {{ $categories->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@include('admin.bdmegashop.category.partials.scripts', ['statusUrl' => url('product-category-status-change')])
@endpush
