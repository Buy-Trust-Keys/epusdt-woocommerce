const settings = window.wc.wcSettings.getSetting('epusdt_data', {});
const label = window.wp.htmlEntities.decodeEntities(settings.title) || 'USDT 支付';
const description = window.wp.htmlEntities.decodeEntities(settings.description) || '';
const icon = settings.icon || '';

const Content = () => {
    return window.wp.element.createElement('div', null, description);
};

const Label = () => {
    return window.wp.element.createElement(
        'span',
        { style: { display: 'flex', alignItems: 'center', gap: '8px' } },
        icon && window.wp.element.createElement('img', {
            src: icon,
            alt: label,
            style: { height: '24px', width: 'auto' }
        }),
        label
    );
};

const Epusdt_Gateway = {
    name: 'epusdt',
    label: window.wp.element.createElement(Label, null),
    content: window.wp.element.createElement(Content, null),
    edit: window.wp.element.createElement(Content, null),
    canMakePayment: () => true,
    ariaLabel: label,
    supports: {
        features: settings.supports || [],
    },
};

window.wc.wcBlocksRegistry.registerPaymentMethod(Epusdt_Gateway);
