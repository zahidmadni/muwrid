const paths = {
    box: 'm3 7 9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4m-9 4v10',
    clock: 'M12 7v5l3 2M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z',
    check: 'm7 12 3 3 7-7M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z',
    truck: 'M3 5h12v12H3zM15 9h4l3 4v4h-7M7 17v3m11-3v3',
    reject: 'm9 9 6 6m0-6-6 6M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z',
    coins: 'M3 6c0 4 18 4 18 0S3 2 3 6Zm0 0v12c0 4 18 4 18 0V6M3 12c0 4 18 4 18 0',
    download: 'M12 3v12m-4-4 4 4 4-4M4 16v4h16v-4',
    upload: 'M12 15V3M8 7l4-4 4 4M4 16v4h16v-4',
    plus: 'M12 5v14M5 12h14',
    refresh: 'M20 8a8 8 0 1 0 0 8m0-8V3m0 5h-5',
    search: 'M20 20l-5-5m2-4a6 6 0 1 1-12 0 6 6 0 0 1 12 0Z',
    eye: 'M2 12s4-6 10-6 10 6 10 6-4 6-10 6S2 12 2 12Zm13 0a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z',
    print: 'M6 8V3h12v5m0 8h3V8H3v8h3m0-3h12v8H6z',
    document: 'M5 3h10l4 4v14H5zM14 3v5h5M8 12h8m-8 4h8',
    filter: 'M3 4h18l-7 8v7l-4 2v-9z',
    settings: 'M4 6h16M4 12h16M4 18h16M8 4v4m8 2v4m-6 2v4',
    bookmark: 'M6 3h12v18l-6-4-6 4z',
    user: 'M4 21v-2c0-5 16-5 16 0v2m-4-12a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z',
    building: 'M4 21V4h11v17m0-12h5v12M2 21h20M8 8h3m-3 4h3m-3 4h3',
    close: 'm5 5 14 14M19 5 5 19',
    copy: 'M8 7h12v14H8zM16 4H4v13',
};

export default {
    props: { name: String },
    setup: () => ({ paths }),
    template: '<svg viewBox="0 0 24 24" aria-hidden="true"><path :d="paths[name]"/></svg>',
};
