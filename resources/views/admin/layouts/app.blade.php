<!DOCTYPE html>
<html lang="en">


<!-- Mirrored from myrathemes.com/delexa/layouts/blue-vertical/index.html by HTTrack Website Copier/3.x [XR&CO'2014], Thu, 06 Apr 2023 20:21:39 GMT -->
<head>
    <meta charset="utf-8" />
    <title>Takshila - Material Design Admin & Dashboard Template</title>
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta content="Premium Multipurpose Admin & Dashboard Template" name="description" />
    <meta content="MyraStudio" name="author" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />

    <!-- App favicon -->
    <link rel="shortcut icon" href="{{ env('ASSET_URL') }}/dashboard/assets/images/favicon.ico">

    <!-- App css -->
    <link href="{{ env('ASSET_URL') }}/dashboard/assets/css/bootstrap.min.css" rel="stylesheet" type="text/css" />
    <link href="{{ env('ASSET_URL') }}/dashboard/assets/css/icons.min.css" rel="stylesheet" type="text/css" />
    <link href="{{ env('ASSET_URL') }}/dashboard/assets/css/theme.min.css" rel="stylesheet" type="text/css" />

     <link href="{{ env('ASSET_URL') }}/dashboard/assets/plugins/datatables/dataTables.bootstrap4.css" rel="stylesheet" type="text/css" />
     <link href="{{ env('ASSET_URL') }}/dashboard/assets/plugins/datatables/responsive.bootstrap4.css" rel="stylesheet" type="text/css" />
     <link href="{{ env('ASSET_URL') }}/dashboard/assets/plugins/datatables/buttons.bootstrap4.css" rel="stylesheet" type="text/css" />
     <link href="{{ env('ASSET_URL') }}/dashboard/assets/plugins/datatables/select.bootstrap4.css" rel="stylesheet" type="text/css" />
     <style>
        .badge:not(.bg-light) { color: #fff !important; }
        .admin-brand-title {
            color: #f8f9fa !important;
            font-size: 28px;
            font-weight: 600;
            line-height: 1;
            letter-spacing: 0.2px;
            font-family: "Segoe UI", "Roboto", "Helvetica Neue", Arial, sans-serif;
            display: inline-flex;
            align-items: center;
            height: 100%;
            margin: 0;
        }
        .admin-brand-title:hover,
        .admin-brand-title:focus {
            color: #ffffff !important;
            text-decoration: none;
        }
     </style>
    @stack('styles')
</head>

<body>

    <!-- Begin page -->
    <div id="layout-wrapper">

        <header id="page-topbar">
            <div class="navbar-header">
                <!-- LOGO -->
                <div class="navbar-brand-box d-flex align-items-center">
                    <a href="{{ route('admin.dashboard') }}" class="admin-brand-title">
                        Portal
                    </a>

                    <button type="button" class="btn btn-sm mr-2 d-lg-none px-3 font-size-16 header-item waves-effect waves-light" id="vertical-menu-btn">
                        <i class="fa fa-fw fa-bars"></i>
                    </button>
                </div>

                <div class="d-flex align-items-center">

                    <!-- <div class="dropdown d-none d-sm-inline-block ml-2">
                        <button type="button" class="btn header-item noti-icon waves-effect waves-light" id="page-header-search-dropdown"
                            data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <i class="mdi mdi-magnify"></i>
                        </button>
                        <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right p-0"
                            aria-labelledby="page-header-search-dropdown">
                            
                            <form class="p-3">
                                <div class="form-group m-0">
                                    <div class="input-group">
                                        <input type="text" class="form-control" placeholder="Search ..." aria-label="Recipient's username">
                                        <div class="input-group-append">
                                            <button class="btn btn-primary" type="submit"><i class="mdi mdi-magnify"></i></button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div> -->

                    <!-- <div class="dropdown d-inline-block">
                        <button type="button" class="btn header-item waves-effect waves-light" 
                            data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <img class="" src="{{ env('ASSET_URL') }}/dashboard/assets/images/flags/us.jpg" alt="Header Language" height="16">
                            <span class="d-none d-sm-inline-block ml-1">English</span>
                            <i class="mdi mdi-chevron-down d-none d-sm-inline-block"></i>
                        </button>
                        <div class="dropdown-menu dropdown-menu-right">
                            
                            <a href="javascript:void(0);" class="dropdown-item notify-item">
                                <img src="{{ env('ASSET_URL') }}/dashboard/assets/images/flags/spain.jpg" alt="user-image" class="mr-1" height="12"> <span class="align-middle">Spanish</span>
                            </a>

                            <a href="javascript:void(0);" class="dropdown-item notify-item">
                                <img src="{{ env('ASSET_URL') }}/dashboard/assets/images/flags/germany.jpg" alt="user-image" class="mr-1" height="12"> <span class="align-middle">German</span>
                            </a>

                            <a href="javascript:void(0);" class="dropdown-item notify-item">
                                <img src="{{ env('ASSET_URL') }}/dashboard/assets/images/flags/italy.jpg" alt="user-image" class="mr-1" height="12"> <span class="align-middle">Italian</span>
                            </a>

                            <a href="javascript:void(0);" class="dropdown-item notify-item">
                                <img src="{{ env('ASSET_URL') }}/dashboard/assets/images/flags/russia.jpg" alt="user-image" class="mr-1" height="12"> <span class="align-middle">Russian</span>
                            </a>
                        </div>
                    </div> -->

                    <!-- <div class="dropdown d-inline-block">
                        <button type="button" class="btn header-item noti-icon waves-effect waves-light" id="page-header-notifications-dropdown"
                            data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <i class="mdi mdi-bell"></i>
                            <span class="badge badge-danger badge-pill">3</span>
                        </button>
                        <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right p-0"
                            aria-labelledby="page-header-notifications-dropdown">
                            <div class="p-3">
                                <div class="row align-items-center">
                                    <div class="col">
                                        <h6 class="m-0"> Notifications </h6>
                                    </div>
                                    <div class="col-auto">
                                        <a href="#!" class="small"> View All</a>
                                    </div>
                                </div>
                            </div>
                            <div data-simplebar style="max-height: 230px;">
                                <a href="#" class="text-reset notification-item">
                                    <div class="media">
                                        <img src="{{ env('ASSET_URL') }}/dashboard/assets/images/users/avatar-2.jpg"
                                            class="mr-3 rounded-circle avatar-xs" alt="user-pic">
                                        <div class="media-body">
                                            <h6 class="mt-0 mb-1">Samuel Coverdale</h6>
                                            <p class="font-size-12 mb-1">You have new follower on Instagram</p>
                                            <p class="font-size-12 mb-0 text-muted"><i class="mdi mdi-clock-outline"></i> 2 min ago</p>
                                        </div>
                                    </div>
                                </a>
                                <a href="#" class="text-reset notification-item">
                                    <div class="media">
                                        <div class="avatar-xs mr-3">
                                            <span class="avatar-title bg-success rounded-circle">
                                                <i class="mdi mdi-cloud-download-outline"></i>
                                            </span>
                                        </div>
                                        <div class="media-body">
                                            <h6 class="mt-0 mb-1">Download Available !</h6>
                                            <p class="font-size-12 mb-1">Latest version of admin is now available. Please download here.</p>
                                            <p class="font-size-12 mb-0 text-muted"><i class="mdi mdi-clock-outline"></i> 4 hours ago</p>
                                        </div>
                                    </div>
                                </a>
                                <a href="#" class="text-reset notification-item">
                                    <div class="media">
                                        <img src="{{ env('ASSET_URL') }}/dashboard/assets/images/users/avatar-3.jpg"
                                            class="mr-3 rounded-circle avatar-xs" alt="user-pic">
                                        <div class="media-body">
                                            <h6 class="mt-0 mb-1">Victoria Mendis</h6>
                                            <p class="font-size-12 mb-1">Just upgraded to premium account.</p>
                                            <p class="font-size-12 mb-0 text-muted"><i class="mdi mdi-clock-outline"></i> 1 day ago</p>
                                        </div>
                                    </div>
                                </a>
                            </div>
                            <div class="p-2 border-top">
                                <a class="btn btn-sm btn-light btn-block text-center" href="javascript:void(0)">
                                    <i class="mdi mdi-arrow-down-circle mr-1"></i> Load More..
                                </a>
                            </div>
                        </div>
                    </div> -->

                    <div class="dropdown d-inline-block ml-2">
                        <button type="button" class="btn header-item waves-effect waves-light" id="page-header-user-dropdown"
                            data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <img class="rounded-circle header-profile-user" src="{{ env('ASSET_URL') }}/dashboard/assets/images/users/avatar-10.jpg"
                                alt="Header Avatar">
                            <span class="d-none d-sm-inline-block ml-1">{{ auth('admin')->user()->name ?? 'Admin' }}</span>
                            <i class="mdi mdi-chevron-down d-none d-sm-inline-block"></i>
                        </button>
                        <div class="dropdown-menu dropdown-menu-right">
                            <form method="POST" action="{{ route('admin.logout') }}" class="mb-0">
                                @csrf
                                <button type="submit" class="dropdown-item d-flex align-items-center justify-content-between w-100 border-0 bg-transparent text-left">
                                    <span>Log Out</span>
                                </button>
                            </form>
                        </div>
                    </div>
                    
                </div>
            </div>
        </header>

        <!-- ========== Left Sidebar Start ========== -->
        <div class="vertical-menu">

            <div data-simplebar class="h-100">

                <!--- Sidemenu -->
                <div id="sidebar-menu">
                    <ul class="metismenu list-unstyled" id="side-menu">
                        <li class="menu-title">Menu</li>
                        @can('dashboard.view')
                        <li>
                            <a href="{{ route('admin.dashboard') }}" class="waves-effect"><i class="mdi mdi-view-dashboard"></i><span>Dashboard</span></a>
                        </li>
                        @endcan
                        @can('users.view')
                        <li>
                            <a href="{{ url('admin/users') }}" class="waves-effect"><i class="mdi mdi-account-multiple"></i><span>Users</span></a>
                        </li>
                        @endcan
                        @can('products.view')
                        <li>
                            <a href="{{ route('admin.products.index') }}" class="waves-effect"><i class="mdi mdi-package-variant"></i><span>Products</span></a>
                        </li>
                        @endcan
                        @can('categories.view')
                        <li class="{{ request()->routeIs('admin.categories.*') ? 'mm-active' : '' }}">
                            <a href="{{ route('admin.categories.index') }}" class="waves-effect"><i class="mdi mdi-tag-multiple"></i><span>Categories</span></a>
                        </li>
                        @endcan
                        @can('cms.view')
                        <li class="{{ request()->routeIs('admin.cms.*') ? 'mm-active' : '' }}">
                            <a href="{{ route('admin.cms.index') }}" class="waves-effect"><i class="mdi mdi-view-dashboard-outline"></i><span>Homepage CMS</span></a>
                        </li>
                        @endcan
                        @can('tags.view')
                        <li class="{{ request()->routeIs('admin.tags.*') ? 'mm-active' : '' }}">
                            <a href="{{ route('admin.tags.index') }}" class="waves-effect"><i class="mdi mdi-tag-text-outline"></i><span>Platform Tags</span></a>
                        </li>
                        @endcan
                        @can('orders.view')
                        <li>
                            <a href="{{ route('admin.orders.index') }}" class="waves-effect"><i class="mdi mdi-cart-outline"></i><span>Orders</span></a>
                        </li>
                        @endcan
                        @can('artisan_applications.view')
                        <li class="{{ request()->routeIs('admin.artisan-applications.*') ? 'mm-active' : '' }}">
                            <a href="{{ route('admin.artisan-applications.index') }}" class="waves-effect"><i class="mdi mdi-hammer"></i><span>Artisan Applications</span></a>
                        </li>
                        @endcan
                        @canany(['careers.view', 'careers.applications.view'])
                        <li class="{{ request()->routeIs('admin.careers.*') ? 'mm-active' : '' }}">
                            <a href="javascript: void(0);" class="has-arrow waves-effect"><i class="mdi mdi-briefcase-outline"></i><span>Careers</span></a>
                            <ul class="sub-menu" aria-expanded="false">
                                @can('careers.view')
                                <li><a href="{{ route('admin.careers.jobs.index') }}">Job Postings</a></li>
                                @endcan
                                @can('careers.applications.view')
                                <li><a href="{{ route('admin.careers.applications.index') }}">Applications</a></li>
                                @endcan
                            </ul>
                        </li>
                        @endcanany
                        @can('blogs.view')
                        <li class="{{ request()->routeIs('admin.blogs.*', 'admin.blog-topics.*') ? 'mm-active' : '' }}">
                            <a href="javascript: void(0);" class="has-arrow waves-effect"><i class="far fa-newspaper"></i><span>Blogs</span></a>
                            <ul class="sub-menu" aria-expanded="false">
                                <li><a href="{{ route('admin.blogs.index') }}">All Blogs</a></li>
                                <li><a href="{{ route('admin.blog-topics.index') }}">Topics</a></li>
                            </ul>
                        </li>
                        @endcan
                        @can('discounts.view')
                        <li class="{{ request()->routeIs('admin.discounts.*') ? 'mm-active' : '' }}">
                            <a href="{{ route('admin.discounts.index') }}" class="waves-effect"><i class="mdi mdi-ticket-percent-outline"></i><span>Discounts</span></a>
                        </li>
                        @endcan
                        @can('affiliates.view')
                        <li class="{{ request()->routeIs('admin.affiliates.*') ? 'mm-active' : '' }}">
                            <a href="{{ route('admin.affiliates.index') }}" class="waves-effect"><i class="mdi mdi-account-cash-outline"></i><span>Affiliates</span></a>
                        </li>
                        @endcan
                        @can('api_logs.view')
                        <li class="{{ request()->routeIs('admin.api-logs.*') ? 'mm-active' : '' }}">
                            <a href="{{ route('admin.api-logs.index') }}" class="waves-effect"><i class="mdi mdi-file-document-outline"></i><span>API Logs</span></a>
                        </li>
                        @endcan
                        @canany(['admins.view', 'roles.view'])
                        <li class="menu-title">Access Control</li>
                        @endcanany
                        @can('admins.view')
                        <li class="{{ request()->routeIs('admin.admins.*') ? 'mm-active' : '' }}">
                            <a href="{{ route('admin.admins.index') }}" class="waves-effect"><i class="mdi mdi-shield-account"></i><span>Admins</span></a>
                        </li>
                        @endcan
                        @can('roles.view')
                        <li class="{{ request()->routeIs('admin.roles.*') ? 'mm-active' : '' }}">
                            <a href="{{ route('admin.roles.index') }}" class="waves-effect"><i class="mdi mdi-key-variant"></i><span>Roles & Permissions</span></a>
                        </li>
                        @endcan
                        @canany(['jewelry_settings.view', 'integrations.view', 'settings.view', 'api_usages.view'])
                        <li class="menu-title">Settings</li>
                        @endcanany
                        @can('jewelry_settings.view')
                        <li class="{{ request()->routeIs('admin.jewelry_settings.edit_all') || request()->is('portal/jewelry-settings/*') ? 'mm-active' : '' }}">
                            <a href="{{ route('admin.jewelry_settings.edit_all') }}" class="waves-effect"><i class="mdi mdi-tune-vertical"></i><span>Pricing Settings</span></a>
                        </li>
                        <li class="{{ request()->routeIs('admin.jewelry_settings.calculator') ? 'mm-active' : '' }}">
                            <a href="{{ route('admin.jewelry_settings.calculator') }}" class="waves-effect"><i class="mdi mdi-calculator"></i><span>Price Calculator</span></a>
                        </li>
                        @endcan
                        @can('integrations.view')
                        <li>
                            <a href="{{ route('admin.integrations.index') }}" class="waves-effect"><i class="mdi mdi-tune"></i><span>Integrations</span></a>
                        </li>
                        @endcan
                        @can('settings.view')
                        <li>
                            <a href="{{ route('admin.settings.prompt') }}" class="waves-effect"><i class="far fa-file-alt"></i><span>Image Prompt</span></a>
                        </li>
                        @endcan
                        @can('api_usages.view')
                        <li>
                            <a href="{{ route('admin.api-usages.index') }}" class="waves-effect"><i class="mdi mdi-chart-timeline-variant"></i><span>API Usage</span></a>
                        </li>
                        @endcan
                    </ul>
                </div>
                <!-- Sidebar -->
            </div>
        </div>
        <!-- Left Sidebar End -->

        <!-- ============================================================== -->
        <!-- Start right Content here -->
        <!-- ============================================================== -->
        <div class="main-content">

            <div class="page-content">
                @yield('content')
            </div>
            <!-- End Page-content -->

            <footer class="footer">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-sm-6">
                            2026 © Takshila.
                        </div>
                        <div class="col-sm-6">
                            <div class="text-sm-right d-none d-sm-block">
                                Design & Develop by Takshila
                            </div>
                        </div>
                    </div>
                </div>
            </footer>

        </div>
        <!-- end main content-->

    </div>
    <!-- END layout-wrapper -->

    <!-- Overlay-->
    <div class="menu-overlay"></div>


    <!-- jQuery  -->
    <script src="{{ env('ASSET_URL') }}/dashboard/assets/js/jquery.min.js"></script>
    <script src="{{ env('ASSET_URL') }}/dashboard/assets/js/bootstrap.bundle.min.js"></script>
    <script src="{{ env('ASSET_URL') }}/dashboard/assets/js/metismenu.min.js"></script>
    <script src="{{ env('ASSET_URL') }}/dashboard/assets/js/waves.js"></script>
    <script src="{{ env('ASSET_URL') }}/dashboard/assets/js/simplebar.min.js"></script>

    <!-- Morris Js-->
    <script src="{{ env('ASSET_URL') }}/dashboard/assets/plugins/morris-js/morris.min.js"></script>
    <!-- Raphael Js-->
    <script src="{{ env('ASSET_URL') }}/dashboard/assets/plugins/raphael/raphael.min.js"></script>

    <!-- Morris Custom Js-->
    <script src="{{ env('ASSET_URL') }}/dashboard/assets/pages/dashboard-demo.js"></script>

    <!-- App js -->
    <script src="{{ env('ASSET_URL') }}/dashboard/assets/js/theme.js"></script>
    
    
      

      <!-- third party js -->
      <script src="{{ env('ASSET_URL') }}/dashboard/assets/plugins/datatables/jquery.dataTables.min.js"></script>
      <script src="{{ env('ASSET_URL') }}/dashboard/assets/plugins/datatables/dataTables.bootstrap4.js"></script>
      <script src="{{ env('ASSET_URL') }}/dashboard/assets/plugins/datatables/dataTables.responsive.min.js"></script>
      <script src="{{ env('ASSET_URL') }}/dashboard/assets/plugins/datatables/responsive.bootstrap4.min.js"></script>
      <script src="{{ env('ASSET_URL') }}/dashboard/assets/plugins/datatables/dataTables.buttons.min.js"></script>
      <script src="{{ env('ASSET_URL') }}/dashboard/assets/plugins/datatables/buttons.bootstrap4.min.js"></script>
      <script src="{{ env('ASSET_URL') }}/dashboard/assets/plugins/datatables/buttons.html5.min.js"></script>
      <script src="{{ env('ASSET_URL') }}/dashboard/assets/plugins/datatables/buttons.flash.min.js"></script>
      <script src="{{ env('ASSET_URL') }}/dashboard/assets/plugins/datatables/buttons.print.min.js"></script>
      <script src="{{ env('ASSET_URL') }}/dashboard/assets/plugins/datatables/dataTables.keyTable.min.js"></script>
      <script src="{{ env('ASSET_URL') }}/dashboard/assets/plugins/datatables/dataTables.select.min.js"></script>
      <script src="{{ env('ASSET_URL') }}/dashboard/assets/plugins/datatables/pdfmake.min.js"></script>
      <script src="{{ env('ASSET_URL') }}/dashboard/assets/plugins/datatables/vfs_fonts.js"></script>



    
    @stack('scripts')
    @yield('script')
</body>


<!-- Mirrored from myrathemes.com/delexa/layouts/blue-vertical/index.html by HTTrack Website Copier/3.x [XR&CO'2014], Thu, 06 Apr 2023 20:21:57 GMT -->
</html>