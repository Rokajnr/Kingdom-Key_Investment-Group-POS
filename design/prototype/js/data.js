/* Sample data for the Kingdom Key retail POS demo. All values are illustrative. */
(function () {
  'use strict';

  var CATEGORIES = [
    { id: 'all', label: 'All products', short: 'All' },
    { id: 'cement', label: 'Cement & build', short: 'Build' },
    { id: 'seed', label: 'Seed & grain', short: 'Seed' },
    { id: 'crop', label: 'Crop care', short: 'Crop care' },
    { id: 'hardware', label: 'Hardware', short: 'Hardware' }
  ];

  var PRODUCTS = [
    { id: 'p1',  name: 'Dangote Cement 50kg', sku: 'CEM-001', cat: 'cement', unit: 'bag',    price: 24500, stock: 340, lowAt: 40, note: '42.5N · 50 kg bag' },
    { id: 'p2',  name: 'Lafarge Supaset 50kg', sku: 'CEM-002', cat: 'cement', unit: 'bag',    price: 25800, stock: 128, lowAt: 30, note: '32.5R · 50 kg bag' },
    { id: 'p3',  name: 'Iron Sheet 28G', sku: 'BLD-014', cat: 'cement', unit: 'sheet',  price: 18500, stock: 210, lowAt: 30, note: '3 m · IBR profile' },
    { id: 'p4',  name: 'SC 403 Hybrid Maize', sku: 'SED-403', cat: 'seed', unit: 'pack',   price: 10000, stock: 124, lowAt: 20, note: '2 kg pack' },
    { id: 'p5',  name: 'SC 719 Hybrid Maize', sku: 'SED-719', cat: 'seed', unit: 'pack',   price: 13000, stock: 86,  lowAt: 20, note: '2 kg pack' },
    { id: 'p6',  name: 'SC 627 Hybrid Maize', sku: 'SED-627', cat: 'seed', unit: 'pack',   price: 11000, stock: 125, lowAt: 20, note: '2 kg pack' },
    { id: 'p7',  name: 'Soya Bean Seed', sku: 'SED-050', cat: 'seed', unit: 'pack',       price: 9500,  stock: 72,  lowAt: 15, note: '2 kg pack' },
    { id: 'p8',  name: 'NPK 23:21:0+4S', sku: 'FER-001', cat: 'crop', unit: 'bag',        price: 78500, stock: 14,  lowAt: 15, note: '50 kg bag' },
    { id: 'p9',  name: 'Urea 50kg', sku: 'FER-002', cat: 'crop', unit: 'bag',             price: 62000, stock: 52,  lowAt: 15, note: '46% nitrogen' },
    { id: 'p10', name: 'WIVOKIL Herbicide', sku: 'AGR-050', cat: 'crop', unit: 'bottle',   price: 7000,  stock: 634, lowAt: 60, note: '500 ml concentrate' },
    { id: 'p11', name: 'Glyphosate 1L', sku: 'AGR-071', cat: 'crop', unit: 'bottle',       price: 8900,  stock: 41,  lowAt: 20, note: 'Systemic weedkiller' },
    { id: 'p12', name: 'Knapsack Sprayer 16L', sku: 'HRD-016', cat: 'hardware', unit: 'unit', price: 38500, stock: 9,  lowAt: 10, note: 'Lever pump · 16 litre' },
    { id: 'p13', name: 'Wheelbarrow', sku: 'HRD-004', cat: 'hardware', unit: 'unit',       price: 45000, stock: 8,   lowAt: 10, note: 'Steel tray · pneumatic wheel' },
    { id: 'p14', name: 'Watering Can 10L', sku: 'HRD-010', cat: 'hardware', unit: 'unit',  price: 12500, stock: 0,   lowAt: 8,  note: 'Galvanised · 10 litre' },
    { id: 'p15', name: 'Hoe', sku: 'HRD-002', cat: 'hardware', unit: 'unit',               price: 6500,  stock: 96,  lowAt: 15, note: 'Forged head · wooden handle' }
  ];

  var CUSTOMERS = [
    { id: 'walkin', name: 'Walk-in customer', initials: 'W', phone: 'No phone number', location: 'Point of sale', type: 'walk-in', limit: 0, outstanding: 0 },
    { id: 'c1', name: 'Grace Phiri', initials: 'GP', phone: '+265 990 000 000', location: 'Area 3, Lilongwe', type: 'customer', limit: 0, outstanding: 0 },
    { id: 'c2', name: 'Kamuzu Agro Dealers Ltd', initials: 'KA', phone: '+265 991 234 567', location: 'Area 25, Lilongwe', type: 'account', limit: 2000000, outstanding: 620000 },
    { id: 'c3', name: 'Felix Mkandawire', initials: 'FM', phone: '+265 999 218 440', location: 'Kanengo, Lilongwe', type: 'customer', limit: 500000, outstanding: 0 },
    { id: 'c4', name: 'Thokozani Mwale', initials: 'TM', phone: '+265 990 314 187', location: 'Limbe, Blantyre', type: 'account', limit: 750000, outstanding: 185000 },
    { id: 'c5', name: 'Blessings Moyo', initials: 'BM', phone: '+265 990 104 729', location: 'Area 25, Lilongwe', type: 'customer', limit: 300000, outstanding: 0 },
    { id: 'c6', name: 'Chisomo Kachingwe', initials: 'CK', phone: '+265 990 418 916', location: 'Ndirande, Blantyre', type: 'account', limit: 450000, outstanding: 90000 },
    { id: 'c7', name: 'Mphatso Nyirenda', initials: 'MN', phone: '+265 990 523 645', location: 'Dowa Boma', type: 'customer', limit: 0, outstanding: 0 },
    { id: 'c8', name: 'John Banda', initials: 'JB', phone: '+265 990 209 458', location: 'Kanengo, Lilongwe', type: 'account', limit: 400000, outstanding: 120000 }
  ];

  function minutesAgo(minutes) {
    return new Date(Date.now() - minutes * 60000).toISOString();
  }

  var SEED_ORDERS = [
    {
      id: 'SALE-00843', customerId: 'c1', date: minutesAgo(45), method: 'cash', status: 'Paid',
      items: [
        { productId: 'p1', qty: 1 },
        { productId: 'p4', qty: 2 },
        { productId: 'p10', qty: 2 },
        { productId: 'p15', qty: 1 }
      ]
    },
    {
      id: 'SALE-00842', customerId: 'walkin', date: minutesAgo(95), method: 'mobile', status: 'Paid',
      reference: 'MP241204.0918.A4521',
      items: [{ productId: 'p1', qty: 2 }]
    },
    {
      id: 'SALE-00841', customerId: 'c2', date: minutesAgo(160), method: 'credit', status: 'Credit',
      items: [
        { productId: 'p8', qty: 2 },
        { productId: 'p9', qty: 1 }
      ]
    },
    {
      id: 'SALE-00840', customerId: 'walkin', date: minutesAgo(230), method: 'cash', status: 'Paid',
      items: [{ productId: 'p2', qty: 1 }]
    },
    {
      id: 'SALE-00839', customerId: 'c3', date: minutesAgo(300), method: 'card', status: 'Paid',
      reference: 'TXN-884120',
      items: [
        { productId: 'p5', qty: 2 },
        { productId: 'p11', qty: 1 }
      ]
    },
    {
      id: 'SALE-00838', customerId: 'walkin', date: minutesAgo(560), method: 'cash', status: 'Paid',
      items: [
        { productId: 'p3', qty: 4 },
        { productId: 'p13', qty: 1 }
      ]
    },
    {
      id: 'SALE-00837', customerId: 'c4', date: minutesAgo(700), method: 'credit', status: 'Credit',
      items: [{ productId: 'p1', qty: 3 }]
    },
    {
      id: 'SALE-00836', customerId: 'c8', date: minutesAgo(820), method: 'mobile', status: 'Paid',
      reference: 'MP241203.1510.B7782',
      items: [
        { productId: 'p4', qty: 1 },
        { productId: 'p10', qty: 3 }
      ]
    }
  ];

  var DASHBOARD = {
    collected: 4285000,
    orders: 128,
    average: 33477,
    chart: {
      labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
      values: [520000, 610000, 480000, 720000, 840000, 610000, 505000]
    },
    topProducts: [
      { id: 'p1', units: 142, revenue: 3479000 },
      { id: 'p8', units: 30, revenue: 2355000 },
      { id: 'p2', units: 40, revenue: 1032000 },
      { id: 'p4', units: 88, revenue: 880000 }
    ]
  };

  window.KK_DATA = {
    CATEGORIES: CATEGORIES,
    PRODUCTS: PRODUCTS,
    CUSTOMERS: CUSTOMERS,
    SEED_ORDERS: SEED_ORDERS,
    DASHBOARD: DASHBOARD,
    VAT_RATE: 0.165,
    STORE: {
      name: 'Kingdom Key Investment Group',
      branch: 'Lilongwe · Main',
      register: 'Register 01',
      address: 'Area 3, Lilongwe, Malawi',
      phone: '+265 991 000 842',
      cashier: 'Chikondi Banda',
      currency: 'MWK'
    }
  };
})();
