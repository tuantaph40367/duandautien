@extends('client.layouts.layout')

@section('content')
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ url('/') }}">Trang chủ</a></li>
            <li class="breadcrumb-item active">Giỏ hàng</li>
        </ol>
    </nav>

    <div class="container py-5">
        <h2 class="mb-4">🛒 Giỏ hàng</h2>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if ($cartItems->count() > 0)
            <form action="{{ route('cart.updateAll') }}" method="POST">
                @csrf
                @method('PUT')

                <div class="table-responsive">
                    <!-- Toast container góc phải -->
                    <!-- Toast container góc phải trên -->
                    <div class="position-fixed top-0 end-0 p-3" style="z-index: 1055; right: 0; top: 10%;">
                        <div id="cartToast" class="toast align-items-center text-white bg-danger border-0" role="alert"
                            aria-live="assertive" aria-atomic="true">
                            <div class="d-flex">
                                <div class="toast-body" id="cartToastBody">
                                    <div class="text-danger small mt-1 qty-error" style="display:none;"></div>
                                </div>
                               
                            </div>
                        </div>
                    </div>


                    <table class="table table-bordered align-middle">
                        <thead class="table-light text-center">
                            <tr>
                                <th>Ảnh</th>
                                <th>Sản phẩm</th>
                                <th>Giá</th>
                                <th>Số lượng</th>
                                <th>Tổng</th>
                                <th>Xoá</th>
                            </tr>
                        </thead>
                        <tbody id="cart-body">
                            @php $grandTotal = 0; @endphp

                            @foreach ($cartItems as $item)
                                @php
                                    $price = $item->variant->price;
                                    $qty = $item->quantity;
                                    $itemTotal = $price * $qty;
                                    $grandTotal += $itemTotal;
                                    $product = $item->variant->product;
                                    $imgPath = $product->images->first()->path ?? $product->image;
                                    $stock = $item->variant->stock_quantity ?? null;
                                @endphp
                                <tr data-variant-id="{{ $item->variant_id }}">
                                    <td class="text-center">
<img src="{{ asset('storage/' . $imgPath) }}" width="80" class="img-thumbnail">
                                    </td>
                                    <td>
                                        <strong>{{ $product->name }}</strong><br>
                                        @foreach ($item->variant->options as $opt)
                                            <small>{{ $opt->attribute->name }}: {{ $opt->option->value }}</small><br>
                                        @endforeach
                                    </td>
                                    <td class="text-end">{{ number_format($price, 0, ',', '.') }}₫</td>
                                    <td class="text-center" style="width:100px">
                                        <input type="number" name="quantities[{{ $item->variant_id }}]"
                                            value="{{ $qty }}" min="1" @if(!is_null($stock)) max="{{ $stock }}" @endif class="form-control update-quantity"
                                            data-variant-id="{{ $item->variant_id }}" @if(!is_null($stock)) data-stock="{{ $stock }}" @endif>
                                    </td>

                                    <td class="text-end item-total">{{ number_format($itemTotal, 0, ',', '.') }}₫</td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-sm btn-danger delete-item">Xoá</button>
                                    </td>
                                </tr>
                            @endforeach

                            <tr>
                                <td colspan="4" class="text-end"><strong>Tổng cộng:</strong></td>
                                <td colspan="2" class="text-end"><strong
                                        id="cart-total-in-table">{{ number_format($grandTotal, 0, ',', '.') }}₫</strong>
                                </td>
                            </tr>

                        </tbody>
                    </table>
                </div>
                <div class="d-flex justify-content-end mb-3">
                    <button type="button" class="btn btn-outline-danger" onclick="clearCart()">🗑 Xoá toàn bộ</button>
                </div>

                <div class="d-flex justify-content-between mt-4">
                    <a href="{{ route('index') }}" class="btn btn-outline-secondary">← Tiếp tục mua hàng</a>
                    <div>
                        <a href="{{ route('checkout.index') }}" class="btn btn-success" id="buyNowBtn" onclick="disableBuyNowButton(this)">Mua ngay</a>
                    </div>
                </div>
            </form>
        @else
            <div class="alert alert-info">Giỏ hàng của bạn đang trống.</div>
        @endif
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
const csrfToken = document.head.querySelector('meta[name="csrf-token"]').content;
            const toastEl = document.getElementById('cartToast');
            const toastBody = document.getElementById('cartToastBody');
            const bsToast = new bootstrap.Toast(toastEl, {
                delay: 5000,
                autohide: true
            });

            // Helper: show toast with type (error|info|success)
            const showToast = (message, type = 'info') => {
                // reset bg classes
                toastEl.classList.remove('bg-danger', 'bg-info', 'bg-success');
                const typeClass = type === 'error' ? 'bg-danger' : (type === 'success' ? 'bg-success' : 'bg-info');
                toastEl.classList.add(typeClass, 'text-white');
                toastBody.textContent = message;
                bsToast.show();
            };

            // Toast cooldown to avoid spamming
            let lastToastTime = 0;
            const toastCooldownMs = 1200;
            const showToastWithCooldown = (message, type = 'info') => {
                const now = Date.now();
                if (now - lastToastTime > toastCooldownMs) {
                    lastToastTime = now;
                    showToast(message, type);
                }
            };

            // Debounce helper
            const debounce = (fn, delay = 400) => {
                let t;
                return function(...args) {
                    clearTimeout(t);
                    t = setTimeout(() => fn.apply(this, args), delay);
                }
            };

            // Normalize and clamp quantity to [1, stock]
            const normalizeAndClamp = (inputEl) => {
                const maxStock = parseInt(inputEl.dataset.stock, 10);
                const prev = inputEl.value;
                let quantity = parseInt(inputEl.value, 10);
                let wasClamped = false;
                if (isNaN(quantity) || quantity < 1) {
                    quantity = 1;
                    wasClamped = true;
                }
                if (!isNaN(maxStock) && quantity > maxStock) {
                    quantity = maxStock;
                    wasClamped = true;
                }
                inputEl.value = quantity;
                return { quantity, wasClamped, maxStock };
            };

            const updateCart = (inputEl, quantity, options = {}) => {
                const variantId = inputEl.dataset.variantId;

                fetch('/cart/update-item', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({
                            variant_id: variantId,
                            quantity: quantity
                        })
                    })
.then(res => res.json())
                    .then(data => {
                        const row = inputEl.closest('tr');
                        const serverAllowed = (typeof data.allowed_quantity !== 'undefined') ? parseInt(data.allowed_quantity, 10) : null;
                        if (serverAllowed !== null) {
                            inputEl.value = serverAllowed;
                        } else {
                            inputEl.value = quantity;
                        }

                        // Cập nhật lại UI trong bảng
                        row.querySelector('.item-total').textContent = data.item_total;
                        document.getElementById('cart-total-in-table').textContent = data.cart_total;

                        // Cập nhật header trực tiếp từ response data
                        if (data.total_quantity !== undefined && data.total_amount !== undefined) {
                            const cartCountEl = document.getElementById('cart-count');
                            if (cartCountEl) {
                                cartCountEl.textContent = data.total_quantity;
                            }

                            const cartTotalEl = document.getElementById('cart-total');
                            if (cartTotalEl) {
                                cartTotalEl.textContent = data.total_amount;
                            }
                        }

                        // Thông báo lỗi từ server
                        if (data && data.success === false) {
                            showToast(data.message || 'Cập nhật giỏ hàng thất bại.', 'error');
                        }

                        // Thông báo khi số lượng đã bị điều chỉnh về tồn kho hiện tại
                        const requestedQty = quantity;
                        const adjustedQty = serverAllowed !== null ? serverAllowed : requestedQty;
                        // Case 1: Server adjusted
                        if (serverAllowed !== null && serverAllowed < requestedQty) {
                            showToast(`Số lượng đã được điều chỉnh về ${serverAllowed} do tồn kho hiện tại chỉ còn ${serverAllowed}.`, 'info');
                        }
                        // Case 2: Client-side clamp (when we detected it earlier)
                        else if (options && options.clamped && options.maxStock) {
                            showToast(`Số lượng đã được điều chỉnh về ${options.maxStock} do tồn kho hiện tại chỉ còn ${options.maxStock}.`, 'info');
                        }
                    })
                    .catch(err => {
                        console.error('Update cart failed:', err);
                    });
            };

            const formEl = document.querySelector('form[action="{{ route('cart.updateAll') }}"]') || document.querySelector('form');
            if (formEl) {
// Prevent Enter key from submitting the form when focused on quantity inputs
                formEl.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter' && e.target && e.target.classList && e.target.classList.contains('update-quantity')) {
                        e.preventDefault();
                    }
                });

                // Notify when clicking spinner arrows while at max
                document.querySelectorAll('.update-quantity').forEach(input => {
                    input.addEventListener('click', function() {
                        const maxStock = parseInt(this.dataset.stock, 10);
                        const current = parseInt(this.value, 10);
                        if (!isNaN(maxStock) && !isNaN(current) && current >= maxStock) {
                            showToastWithCooldown(`Bạn đã đạt số lượng tối đa. Tồn kho hiện tại chỉ còn ${maxStock}.`, 'info');
                        }
                    });
                });
            }

            document.querySelectorAll('.update-quantity').forEach(input => {
                // Change (fires on blur/commit)
                input.addEventListener('change', function() {
                    const result = normalizeAndClamp(this);
                    updateCart(this, result.quantity, { clamped: result.wasClamped, maxStock: result.maxStock });
                });

                // Recalculate and update on input (debounced)
                input.addEventListener('input', debounce(function() {
                    const result = normalizeAndClamp(this);
                    updateCart(this, result.quantity, { clamped: result.wasClamped, maxStock: result.maxStock });
                }, 500));

                // Ensure update on blur
                input.addEventListener('blur', function() {
                    const result = normalizeAndClamp(this);
                    updateCart(this, result.quantity, { clamped: result.wasClamped, maxStock: result.maxStock });
                });

                // Handle Enter to force update without form submit
                input.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        const result = normalizeAndClamp(this);
                        updateCart(this, result.quantity, { clamped: result.wasClamped, maxStock: result.maxStock });
                    }

                    // Notify when trying to go above max using keyboard
                    if (e.key === 'ArrowUp' || e.key === 'PageUp') {
                        const maxStock = parseInt(this.dataset.stock, 10);
                        const current = parseInt(this.value, 10);
                        if (!isNaN(maxStock) && !isNaN(current) && current >= maxStock) {
                            e.preventDefault();
showToastWithCooldown(`Bạn đã đạt số lượng tối đa. Tồn kho hiện tại chỉ còn ${maxStock}.`, 'info');
                        }
                    }
                });

                // Notify when trying to go above max using mouse wheel while focused
                input.addEventListener('wheel', function(e) {
                    if (document.activeElement === this && e.deltaY < 0) { // scroll up increases value
                        const maxStock = parseInt(this.dataset.stock, 10);
                        const current = parseInt(this.value, 10);
                        if (!isNaN(maxStock) && !isNaN(current) && current >= maxStock) {
                            e.preventDefault();
                            showToastWithCooldown(`Bạn đã đạt số lượng tối đa. Tồn kho hiện tại chỉ còn ${maxStock}.`, 'info');
                        }
                    }
                }, { passive: false });
            });
        });

        // Disable buy now button to prevent multiple clicks
        function disableBuyNowButton(button) {
            // Disable the button immediately
            button.style.pointerEvents = 'none';
            button.classList.add('disabled');
            
            // Store original text
            const originalText = button.textContent;
            
            // Show loading state
            button.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status"></span>Đang xử lý...';
            
            // Add a small delay to allow the UI to update before navigation
            setTimeout(() => {
                window.location.href = button.href;
            }, 100);
            
            // Re-enable button after 3 seconds as fallback (in case navigation fails)
            setTimeout(() => {
                button.style.pointerEvents = 'auto';
                button.classList.remove('disabled');
                button.textContent = originalText;
            }, 3000);
            
            // Prevent default link behavior since we're handling navigation manually
            return false;
        }

        // Clear entire cart function
        function clearCart() {
            if (confirm('Bạn có chắc muốn xóa toàn bộ giỏ hàng?')) {
                fetch('/cart/clear-ajax', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.head.querySelector('meta[name="csrf-token"]').content
                    }
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        location.reload(); // Reload to show empty cart
                    }
                })
                .catch(err => console.error('Clear cart failed:', err));
            }
        }
    </script>




@section('footer')
@include('client.layouts.partials.footer')
@endsection
@endsection