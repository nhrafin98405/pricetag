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
        <li class="{{ request()->routeIs('admin.products.*', 'admin.categories.*', 'admin.collections.*', 'admin.attributes.*') ? 'mm-active' : '' }}">

            <a href="javascript:;" class="has-arrow">
                <div class="parent-icon">
                    <i class="bx bx-shopping-bag"></i>
                </div>
                <div class="menu-title">Product</div>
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

                <!-- Collections -->
                <li class="{{ request()->routeIs('admin.collections.*') ? 'mm-active' : '' }}">
                    <a href="{{ route('admin.collections.index') }}">
                        <i class="bx bx-radio-circle"></i>
                        Collections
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

        <!-- Inventory Management -->
        <li class="{{ request()->routeIs('admin.warehouses.*', 'admin.inventory-locations.*', 'admin.inventory-stocks.*', 'admin.inventory.*') ? 'mm-active' : '' }}">

            <a href="javascript:;" class="has-arrow">
                <div class="parent-icon">
                    <i class="bx bx-package"></i>
                </div>
                <div class="menu-title">Inventory</div>
            </a>

            <ul>

                <!-- Warehouses -->
                <li class="{{ request()->routeIs('admin.warehouses.*') ? 'mm-active' : '' }}">
                    <a href="{{ route('admin.warehouses.index') }}">
                        <i class="bx bx-radio-circle"></i>
                        Warehouses
                    </a>
                </li>

                <!-- Inventory Locations -->
                <li class="{{ request()->routeIs('admin.inventory-locations.*') ? 'mm-active' : '' }}">
                    <a href="{{ route('admin.inventory-locations.index') }}">
                        <i class="bx bx-radio-circle"></i>
                        Inventory Locations
                    </a>
                </li>

                <!-- Stock Management -->
                <li class="{{ request()->routeIs('admin.inventory-stocks.*') ? 'mm-active' : '' }}">
                    <a href="{{ route('admin.inventory-stocks.index') }}">
                        <i class="bx bx-package"></i>
                        <div>Stock Management</div>
                    </a>
                </li>

            </ul>
        </li>

        <!-- Customer Management -->
        @can('customers.view')
        <li class="{{ request()->routeIs('admin.customers.*') ? 'mm-active' : '' }}">
            <a href="{{ route('admin.customers.index') }}">
                <div class="parent-icon">
                    <i class="bx bx-group"></i>
                </div>
                <div class="menu-title">Customers</div>
            </a>
        </li>
        @endcan

        <!-- Marketing Management -->
        @canany(['coupons.view', 'email-campaigns.view'])
        <li class="{{ request()->routeIs('admin.coupons.*', 'admin.email-campaigns.*') ? 'mm-active' : '' }}">

            <a href="javascript:;" class="has-arrow">
                <div class="parent-icon">
                    <i class="bx bx-purchase-tag"></i>
                </div>
                <div class="menu-title">Marketing</div>
            </a>

            <ul>

                <!-- Coupons & Discounts -->
                @can('coupons.view')
                <li class="{{ request()->routeIs('admin.coupons.*') ? 'mm-active' : '' }}">
                    <a href="{{ route('admin.coupons.index') }}">
                        <i class="bx bx-radio-circle"></i>
                        Coupons & Discounts
                    </a>
                </li>
                @endcan

                <!-- Email Campaigns -->
                @can('email-campaigns.view')
                <li class="{{ request()->routeIs('admin.email-campaigns.*') ? 'mm-active' : '' }}">
                    <a href="{{ route('admin.email-campaigns.index') }}">
                        <i class="bx bx-radio-circle"></i>
                        Email Campaigns
                    </a>
                </li>
                @endcan

            </ul>
        </li>
        @endcanany

        <!-- Payment & Orders Management -->
        @canany(['orders.view','orders.manage','orders.cancel','payments.view','payments.edit','payments.manage'])

        <li class="{{ request()->routeIs(
                'admin.payment-providers.*',
                'admin.orders.*',
                'admin.payments.*',
                'admin.refunds.*'
            ) ? 'mm-active' : '' }}">

            <a href="javascript:;" class="has-arrow">
                <div class="parent-icon">
                    <i class="bx bx-credit-card"></i>
                </div>
                <div class="menu-title">Payment & Orders</div>
            </a>

            <ul>

                {{-- Order Management --}}
                @can('orders.view')
                <li class="{{ request()->routeIs('admin.orders.*') ? 'mm-active' : '' }}">
                    <a href="{{ route('admin.orders.index') }}">
                        <i class="bx bx-radio-circle"></i>
                        Order Management
                    </a>
                </li>
                @endcan

                {{-- Payment Providers --}}
                @canany(['payments.view', 'payments.edit', 'payments.manage'])
                <li class="{{ request()->routeIs('admin.payment-providers.*') ? 'mm-active' : '' }}">
                    <a href="{{ route('admin.payment-providers.index') }}">
                        <i class="bx bx-radio-circle"></i>
                        Payment Providers
                    </a>
                </li>
                @endcanany

                {{-- Payments --}}
                @can('payments.view')
                <li class="{{ request()->routeIs('admin.payments.*') ? 'mm-active' : '' }}">
                    <a href="{{ route('admin.payments.index') }}">
                        <i class="bx bx-radio-circle"></i>
                        Payments
                    </a>
                </li>
                @endcan

                {{-- Refunds --}}
                @can('payments.view')
                <li class="{{ request()->routeIs('admin.refunds.*') ? 'mm-active' : '' }}">
                    <a href="{{ route('admin.refunds.index') }}">
                        <i class="bx bx-radio-circle"></i>
                        Refunds
                    </a>
                </li>
                @endcan

            </ul>

        </li>
        @endcanany

        <!-- Membership Management -->
        @can('memberships.view')
        <li class="{{ request()->routeIs('admin.membership-tiers.*', 'admin.customer-memberships.*') ? 'mm-active' : '' }}">

            <a href="javascript:;" class="has-arrow">
                <div class="parent-icon">
                    <i class="bx bx-award"></i>
                </div>
                <div class="menu-title">Membership</div>
            </a>

            <ul>

                <!-- Membership Tiers -->
                <li class="{{ request()->routeIs('admin.membership-tiers.*') ? 'mm-active' : '' }}">
                    <a href="{{ route('admin.membership-tiers.index') }}">
                        <i class="bx bx-radio-circle"></i>
                        Membership Tiers
                    </a>
                </li>

                <!-- Customer Memberships -->
                <li class="{{ request()->routeIs('admin.customer-memberships.*') ? 'mm-active' : '' }}">
                    <a href="{{ route('admin.customer-memberships.index') }}">
                        <i class="bx bx-radio-circle"></i>
                        Customer Memberships
                    </a>
                </li>

            </ul>

        </li>
        @endcan

    </ul>
    <!--end navigation-->

</div>
<!--end sidebar wrapper-->