const paths = {
    heart: 'M20.8 8.8c0 3.9-5.2 7.4-8.8 10.5C8.4 16.2 3.2 12.7 3.2 8.8a4.5 4.5 0 0 1 8.8-1.6 4.5 4.5 0 0 1 8.8 1.6Z',
    share: 'M8.5 10.5l7-4m-7 7 7 4M8.5 12a2.5 2.5 0 1 1-5 0 2.5 2.5 0 0 1 5 0Zm12-7a2.5 2.5 0 1 1-5 0 2.5 2.5 0 0 1 5 0Zm0 14a2.5 2.5 0 1 1-5 0 2.5 2.5 0 0 1 5 0Z',
    quote: 'M6 3h12a1 1 0 0 1 1 1v17l-3-2-4 2-4-2-3 2V4a1 1 0 0 1 1-1Zm6 3v8m3-7h-3.5a1.5 1.5 0 0 0 0 3h1a1.5 1.5 0 0 1 0 3H9',
    catalog: 'M4 3h3v18H4zM10 3h4v18h-4zM17 3h3v18h-3zM4 16h3m3-9h4m3 9h3',
    cart: 'M2 4h3l3 12h11m-12-4 13-1 2-6m-8-2v6m-3-3h6M10 20a1 1 0 1 1-2 0 1 1 0 0 1 2 0Zm9 0a1 1 0 1 1-2 0 1 1 0 0 1 2 0Z',
    trash: 'M3 6h18m-2 0-1 14H6L5 6m4 0V3h6v3m-5 4v6m4-6v6',
    lock: 'M5 10h14v11H5zm3 0V7a4 4 0 1 1 8 0v3m-4 4v3',
    pack: 'm12 3 9 5v9l-9 5-9-5V8Zm-9 5 9 5 9-5m-9 5v9m-5-16 9 5v3',
    unit: 'm12 2 4 2v5l-4 2-4-2V4Zm-4 2 4 2 4-2m-4 2v5m-5-1 5 2.5v5L7 20l-5-2.5v-5Zm-5 2.5 5 2.5 5-2.5M7 15v5m10-10 5 2.5v5L17 20l-5-2.5v-5Zm-5 2.5 5 2.5 5-2.5M17 15v5',
    barcode: 'M3 5v14m3-14v14m4-14v14m3-14v14m4-14v14m4-14v14',
    truck: 'M2 5h12v12H2zm12 4h4l4 4v4h-3m-5 0h1m3-8v4h4M9 18a2 2 0 1 1-4 0 2 2 0 0 1 4 0Zm10 0a2 2 0 1 1-4 0 2 2 0 0 1 4 0Z',
    expand: 'M13 11l7-7m-6 0h6v6M11 13l-7 7m6 0H4v-6',
};

export default {
    props: ['name'],
    setup: () => ({ paths }),
    template: '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path :d="paths[name]"/></svg>',
};
