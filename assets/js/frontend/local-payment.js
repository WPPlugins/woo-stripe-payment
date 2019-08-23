(function($, wc_stripe) {

    var stripe = Stripe(wc_stripe_local_payment_params.api_key);

    /**
     * [LocalPayment description]
     */
    function LocalPayment(params) {
        wc_stripe.BaseGateway.call(this, params);
        wc_stripe.CheckoutGateway.call(this);

        $(document.body).on('click', '#place_order', this.place_order.bind(this));
    }

    LocalPayment.prototype = $.extend({}, wc_stripe.BaseGateway.prototype, wc_stripe.CheckoutGateway.prototype);


    LocalPayment.prototype.initialize = function() {
        this.mount_button();
    }

    /**
     * [createSource description]
     * @return {[type]} [description]
     */
    LocalPayment.prototype.createSource = function() {
        return new Promise(function(resolve, reject) {
            this.stripe.createSource(this.element, this.getSourceArgs()).then(function(result) {
                if (result.error) {
                    this.submit_error(result.error.message);
                } else {
                    this.payment_token_received = true;
                    $(this.token_selector).val(result.source.id);
                    $(this.container).closest('form').submit();
                }
                resolve();
            }.bind(this)).catch(function(e) {
                this.submit_error(e.message);
            }.bind(this))
        }.bind(this));
    }

    LocalPayment.prototype.place_order = function(e) {
        if (this.is_gateway_selected()) {
            if (!this.payment_token_received) {
                e.preventDefault();
                this.createSource();
            }
        }
    }

    LocalPayment.prototype.updated_checkout = function() {
        if (this.payment_token_received) {
            this.show_place_order();
        }
    }

    LocalPayment.prototype.show_payment_button = function() {
        this.show_place_order();
    }

    /**
     * [Leave empty so that the place order button is not hidden]
     * @return {[type]} [description]
     */
    LocalPayment.prototype.hide_place_order = function() {

    }

    LocalPayment.prototype.show_place_order = function() {
        wc_stripe.CheckoutGateway.prototype.show_place_order.apply(this, arguments);
        if (this.payment_token_received) {
            $('#place_order').text($('#place_order').data('value'));
        }
    }

    LocalPayment.prototype.getSourceArgs = function() {
        return {
            type: this.params.local_payment_type,
            amount: this.get_total_price_cents(),
            currency: this.get_currency(),
            owner: {
                name: this.get_customer_name('#billing')
            },
            redirect: {
                return_url: this.params.return_url
            }
        }
    }

    LocalPayment.prototype.updated_checkout = function() {
        this.mount_button()
    }

    LocalPayment.prototype.mount_button = function() {
        var id = '#wc_stripe_local_payment_' + this.gateway_id;
        if ($(id).length) {
            $(id).empty();
            if (!this.element) {
                this.element = this.elements.create(this.elementType, this.params.element_params);
            }
            this.element.mount(id);
        }

    }

    /*********** iDEAL ***********/
    function IDEAL(params) {
        this.elementType = 'idealBank';
        LocalPayment.call(this, params);
    }

    /******* Sepa *******/
    function Sepa() {
        this.elementType = 'iban';
        LocalPayment.call(this, params);
    }

    IDEAL.prototype = $.extend({}, LocalPayment.prototype, IDEAL.prototype);

    Sepa.prototype = $.extend({}, LocalPayment.prototype, Sepa.prototype);

    /**
     * Local payment types that require JS integration
     * @type {Object}
     */
    const types = {
        'ideal': IDEAL,
        'sepa_debit': Sepa
    }

    for (var i in wc_stripe_local_payment_params.gateways) {
        var params = wc_stripe_local_payment_params.gateways[i];
        if (types[params.local_payment_type]) {
            new types[params.local_payment_type](params);
        }
    }

}(jQuery, window.wc_stripe))