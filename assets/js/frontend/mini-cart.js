(function ($, wc_stripe) {

    /**
     *
     * @param container
     * @constructor
     */
    function MiniCart(params) {
        this.message_container = '.widget_shopping_cart_content';
        wc_stripe.BaseGateway.call(this, params);
    }

    /**
     * This is the mini-cart so always return "cart" for the page.
     * @returns {string}
     */
    MiniCart.prototype.get_page = function () {
        return 'cart';
    }

    MiniCart.prototype.add_gateway_active_class = function () {
        $(this.container).addClass('active');
    }

    MiniCart.prototype.init_events = function () {

    }

    MiniCart.prototype.get_gateway_data = function () {
        return $(this.container).find('#' + this.gateway_id + '_' + this.get_page() + '_data').data('gateway');
    }

    MiniCart.prototype.set_gateway_data = function (data) {
        $(this.container).find('#' + this.gateway_id + '_' + this.get_page() + '_data').data('gateway', data);
    }

    /*------------------------- GPay -------------------------*/
    function GPay(params) {
        MiniCart.apply(this, arguments);
    }

    GPay.prototype = Object.assign({}, wc_stripe.BaseGateway.prototype, MiniCart.prototype, wc_stripe.GooglePay.prototype);

    GPay.prototype.initialize = function () {
        this.container = container + ' ' + this.container;
        this.createPaymentsClient();
        this.isReadyToPay().then(function () {
            this.$button.find('.gpay-button').addClass('button');
            this.append_button();
        }.bind(this));
    }

    /**
     * @return {[type]}
     */
    GPay.prototype.create_button = function () {
        wc_stripe.GooglePay.prototype.create_button.apply(this, arguments);
    }

    GPay.prototype.append_button = function () {
        if (this.$button && $(this.container).find('.wc-stripe-gpay-mini-cart').is(':empty')) {
            $(this.container).find('.wc-stripe-gpay-mini-cart').append(this.$button);
            this.add_gateway_active_class();
        }
    }

    /*------------------------- ApplePay -------------------------*/
    function ApplePay(params) {
        MiniCart.apply(this, arguments);
    }

    ApplePay.prototype = Object.assign({}, wc_stripe.BaseGateway.prototype, MiniCart.prototype, wc_stripe.ApplePay.prototype);


    ApplePay.prototype.initialize = function () {
        this.container = container + ' ' + this.container;
        wc_stripe.ApplePay.prototype.initialize.apply(this, arguments);
    }

    ApplePay.prototype.append_button = function () {
        if (this.$button && $(this.container).find('.wc-stripe-applepay-mini-cart').is(':empty')) {
            $(this.container).find('.wc-stripe-applepay-mini-cart').append(this.$button);
            this.$button.addClass('button');
            this.add_gateway_active_class();
        }
    }

    /*------------------------- PaymentRequest -------------------------*/
    function PaymentRequest(params) {
        MiniCart.apply(this, arguments);
    }

    PaymentRequest.prototype = Object.assign({}, wc_stripe.BaseGateway.prototype, MiniCart.prototype, wc_stripe.PaymentRequest.prototype);

    PaymentRequest.prototype.initialize = function () {
        this.container = container + ' ' + this.container;
        wc_stripe.PaymentRequest.prototype.initialize.apply(this, arguments);
    }

    PaymentRequest.prototype.create_button = function () {
        this.append_button();
    }

    PaymentRequest.prototype.append_button = function () {
        if ($(this.container).find('.wc-stripe-payment-request-mini-cart').is(':empty')) {
            this.paymentRequestButton.mount($(this.container).find('.wc-stripe-payment-request-mini-cart').first()[0]);
            $(this.container).find('.wc-stripe-payment-request-mini-cart').addClass('button');
            this.add_gateway_active_class();
        }
    }

    /*-------------------------------------------------------------------------*/

    var gateways = [], container = null;

    if (typeof wc_stripe_googlepay_mini_cart_params !== 'undefined') {
        gateways.push([GPay, wc_stripe_googlepay_mini_cart_params]);
    }
    if (typeof wc_stripe_applepay_mini_cart_params !== 'undefined') {
        gateways.push([ApplePay, wc_stripe_applepay_mini_cart_params]);
    }
    if (typeof wc_stripe_payment_request_mini_cart_params !== 'undefined') {
        gateways.push([PaymentRequest, wc_stripe_payment_request_mini_cart_params]);
    }

    function load_mini_cart() {
        $('.widget_shopping_cart_content').not(':empty').each(function (idx, el) {
            if ($(el).find('.wc-stripe-mini-cart-payment-methods').length) {
                var $parent = $(el).parent();
                if ($parent.length) {
                    var class_name = 'wc-stripe-mini-cart-idx-' + idx;
                    $parent.addClass(class_name);
                    container = '.' + class_name + ' .widget_shopping_cart_content';
                    gateways.forEach(function (gateway) {
                        new gateway[0](gateway[1]);
                    })
                }
            }
        });
    }

    $(document.body).on('wc_fragments_refreshed wc_fragments_loaded', load_mini_cart);

}(jQuery, window.wc_stripe));