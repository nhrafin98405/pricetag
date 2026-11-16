<!--sidebar wrapper -->
<div class="sidebar-wrapper" data-simplebar="true">

    <!-- Sidebar Header -->
    <div class="sidebar-header">
        <div>
            <img src="{{ asset('admin/assets/images/logo-icon.png') }}"
                class="logo-icon"
                alt="PriceTag Logo">
        </div>

        <div>
            <h4 class="logo-text">PriceTag</h4>
        </div>

        <div class="toggle-icon ms-auto">
            <i class="bx bx-arrow-back"></i>
        </div>
    </div>

    <!-- Navigation -->
    <ul class="metismenu" id="menu">

        <!-- Dashboard -->
        <li class="{{ request()->routeIs('admin.dashboard') ? 'mm-active' : '' }}">
            <a href="{{ route('admin.dashboard') }}">
                <div class="parent-icon">
                    <i class="bx bx-home-alt"></i>
                </div>
                <div class="menu-title">Dashboard</div>
            </a>
        </li>


        <!-- Product Management -->
        <li class="{{ request()->routeIs('admin.products.*', 'admin.categories.*', 'admin.attributes.*') ? 'mm-active' : '' }}">

            <a href="javascript:;" class="has-arrow">
                <div class="parent-icon">
                    <i class="bx bx-shopping-bag"></i>
                </div>
                <div class="menu-title">Product Management</div>
            </a>

            <ul>

                <!-- Products -->
                <li class="{{ request()->routeIs('admin.products.*') ? 'mm-active' : '' }}">
                    <a href="{{ route('admin.products.index') }}">
                        <i class="bx bx-radio-circle"></i>
                        Products
                    </a>
                </li>

                <!-- Categories -->
                <li class="{{ request()->routeIs('admin.categories.*') ? 'mm-active' : '' }}">
                    <a href="{{ route('admin.categories.index') }}">
                        <i class="bx bx-radio-circle"></i>
                        Categories
                    </a>
                </li>

                <!-- Attributes -->
                <li class="{{ request()->routeIs('admin.attributes.*') ? 'mm-active' : '' }}">
                    <a href="{{ route('admin.attributes.index') }}">
                        <i class="bx bx-radio-circle"></i>
                        Attributes
                    </a>
                </li>

            </ul>
        </li>


        <!-- Homepage CMS -->
        <li class="{{ request()->routeIs('admin.homepage-sections.*', 'admin.homepage-banners.*', 'admin.homepage-section-items.*') ? 'mm-active' : '' }}">

            <a href="javascript:;" class="has-arrow">
                <div class="parent-icon">
                    <i class="bx bx-layout"></i>
                </div>
                <div class="menu-title">Homepage CMS</div>
            </a>

            <ul>

                <!-- Homepage Sections -->
                <li class="{{ request()->routeIs('admin.homepage-sections.*') ? 'mm-active' : '' }}">
                    <a href="{{ route('admin.homepage-sections.index') }}">
                        <i class="bx bx-radio-circle"></i>
                        Homepage Sections
                    </a>
                </li>

                <!-- Homepage Banners -->
                <li class="{{ request()->routeIs('admin.homepage-banners.*') ? 'mm-active' : '' }}">
                    <a href="{{ route('admin.homepage-banners.index') }}">
                        <i class="bx bx-radio-circle"></i>
                        Homepage Banners
                    </a>
                </li>

                <!-- Homepage Section Items -->
                <li class="{{ request()->routeIs('admin.homepage-section-items.*') ? 'mm-active' : '' }}">
                    <a href="{{ route('admin.homepage-section-items.index') }}">
                        <i class="bx bx-radio-circle"></i>
                        Section Items
                    </a>
                </li>

            </ul>
        </li>

    </ul>
    <!--end navigation-->

</div>
<!--end sidebar wrapper-->