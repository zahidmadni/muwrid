export default {
    props: ['amount', 'format', 'symbol', 'label'],
    template: `
        <strong class="mawrid-riyal-amount" dir="ltr">
            <img class="mawrid-riyal-symbol" :src="symbol" :alt="label">
            <bdi>{{ format(amount) }}</bdi>
        </strong>
    `,
};
