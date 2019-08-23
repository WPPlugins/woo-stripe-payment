(function($, wc_stripe) {

    function ApplePay() {
        wc_stripe.BaseGateway.call(this, wc_stripe_applepay_product_params);
        wc_stripe.ProductGateway.call(this);
    }

    /**
     * [prototype description]
     * @type {[type]}
     */
    ApplePay.prototype = $.extend({}, wc_stripe.BaseGateway.prototype, wc_stripe.ProductGateway.prototype, wc_stripe.ApplePay.prototype);

    /**
     * @return {[type]}
     */
    ApplePay.prototype.canMakePayment = function() {
        wc_stripe.ApplePay.prototype.canMakePayment.call(this).then(function() {
            $('[name="quantity"]').val(0);
            // Apple Pay is enable, so add to cart each time the user updates quantity.
            $(document.body).on('change', '[name="quantity"]', this.add_to_cart.bind(this));
        }.bind(this))
    }

    /**
     * @param  {[type]}
     * @return {[type]}
     */
    ApplePay.prototype.start = function(e) {
        if (this.get_quantity() == 0) {
            e.preventDefault();
            this.submit_error(this.params.messages.invalid_amount);
        } else {
            wc_stripe.ApplePay.prototype.start.apply(this, arguments);
        }
    }

    /**
     * @return {[type]}
     */
    ApplePay.prototype.append_button = function() {
        $('#wc-stripe-applepay-container').append(this.$button);
    }

    new ApplePay();

}(jQuery, wc_stripe))