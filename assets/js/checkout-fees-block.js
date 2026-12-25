( function( wp, wc, params ) {
	'use strict';

	var el = wp.element.createElement;
	var useState = wp.element.useState;
	var checkout = wc.blocksCheckout;

	function PriorityOption( props ) {
		var data = ( props.extensions && props.extensions[ params.namespace ] ) || {};
		var pendingState = useState( null );
		var errorState = useState( false );
		var pending = pendingState[ 0 ];
		var checked = null === pending ? !! data.priority : pending;

		function onChange( event ) {
			var value = event.target.checked;

			pendingState[ 1 ]( value );
			errorState[ 1 ]( false );

			checkout.extensionCartUpdate( {
				namespace: params.namespace,
				data: { priority: value }
			} ).catch( function() {
				errorState[ 1 ]( true );
			} ).finally( function() {
				// Fall back to the saved cart value.
				pendingState[ 1 ]( null );
			} );
		}

		return el( checkout.TotalsWrapper, null,
			el( 'div', { className: 'wc-block-components-totals-item kur-wcsf-priority', style: { display: 'block' } },
				el( 'strong', null, params.heading ),
				el( 'label', { htmlFor: 'kur_wcsf_priority_block', style: { display: 'flex', gap: '8px', alignItems: 'center', marginTop: '8px' } },
					el( 'input', {
						type: 'checkbox',
						id: 'kur_wcsf_priority_block',
						checked: checked,
						disabled: null !== pending,
						onChange: onChange
					} ),
					el( 'span', null, params.label )
				),
				errorState[ 0 ] ? el( 'p', { role: 'alert' }, params.error ) : null
			)
		);
	}

	wp.plugins.registerPlugin( 'kur-wcsf-priority', {
		scope: 'woocommerce-checkout',
		render: function() {
			return el( checkout.ExperimentalOrderMeta, null, el( PriorityOption ) );
		}
	} );
} )( window.wp, window.wc, window.kurWcsfBlockParams );
