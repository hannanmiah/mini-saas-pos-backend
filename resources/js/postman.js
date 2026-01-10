pm.request.headers.add({key: 'X-Tenant-ID', value: pm.globals.get('tenantId')});

pm.request.addHeader({
    key: "Authorization",
    value: `Bearer ${pm.globals.get('token')}`
})