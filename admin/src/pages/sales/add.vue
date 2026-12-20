<script setup>
import { useCurrency } from '../../composables/useCurrency'
import supertronickDarkLogo from '../../assets/images/logo/supertronick-dark.png'

const { currency, fetchCurrency } = useCurrency()

// Modales de factura electrónica
const showInvoiceChoiceDialog = ref(false)
const showInvoicePreviewDialog = ref(false)
const lastInvoice = ref(null)

const bcvRate = computed(() => Number(currency.effective_rate || currency.bcv_rate || 0))

const toBs = amount => {
  const val = Number(amount || 0) * bcvRate.value

  return `Bs. ${val.toLocaleString('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`
}

const toUsd = amount => {
  const val = Number(amount || 0)

  return `$ ${val.toLocaleString('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`
}

const openInvoicePreview = () => {
  showInvoiceChoiceDialog.value = false
  showInvoicePreviewDialog.value = true
}

const printInvoice = () => {
  const el = document.getElementById('st-invoice-print')
  if (!el)
    return

  const win = window.open('', '_blank', 'width=900,height=900')
  if (!win) {
    window.print()

    return
  }

  win.document.write(`<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Factura Electrónica #${lastInvoice.value?.id || ''}</title>
  <style>
    @page { size: letter portrait; margin: 14mm; }
    * { box-sizing: border-box; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
    html, body { margin: 0; padding: 0; background: #ffffff; color: #141923; font-family: Arial, Helvetica, sans-serif; }
    .st-invoice-sheet { padding: 0; width: 100%; background: #ffffff; color: #141923; }
    .st-inv-header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 3px solid #83de5f; padding-bottom: 14px; margin-bottom: 18px; }
    .st-inv-logo { height: 42px; width: auto; display: block; margin-bottom: 6px; }
    .st-inv-tag { font-size: 10px; font-weight: 700; color: #2d7a1a; letter-spacing: 0.12em; }
    .st-inv-right { text-align: right; }
    .st-inv-num { font-size: 18px; font-weight: 800; color: #0e141d; }
    .st-inv-meta { font-size: 12px; color: #556070; margin-top: 2px; }
    .st-inv-rate { margin-top: 6px; display: inline-block; padding: 3px 10px; border-radius: 6px; font-size: 12px; font-weight: 700; background: #eaf9e4; color: #216112; }
    .st-inv-client { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; background: #f5f7fa; padding: 12px 16px; border-radius: 8px; font-size: 12px; margin-bottom: 18px; }
    .st-inv-table { width: 100%; border-collapse: collapse; margin-bottom: 22px; font-size: 12px; }
    .st-inv-table th { background: #0e141d; color: #ffffff; padding: 10px 12px; text-align: left; font-size: 10px; text-transform: uppercase; letter-spacing: 0.06em; }
    .st-inv-table th.text-center, .st-inv-table td.text-center { text-align: center; }
    .st-inv-table th.text-right, .st-inv-table td.text-right { text-align: right; }
    .st-inv-table td { padding: 10px 12px; border-bottom: 1px solid #e5e9f0; vertical-align: top; }
    .st-inv-sku { font-size: 10px; color: #6b7688; }
    .st-inv-bs { font-size: 11px; color: #2d7a1a; font-weight: 600; }
    .st-inv-footer { display: flex; justify-content: space-between; align-items: center; gap: 24px; padding-top: 12px; border-top: 1px solid #e5e9f0; }
    .st-inv-qr { display: flex; align-items: center; gap: 12px; }
    .st-inv-qr img { width: 98px; height: 98px; border: 1px solid #d7dde6; padding: 4px; border-radius: 8px; background: #fff; }
    .st-inv-qr-text { font-size: 11px; color: #445060; line-height: 1.4; }
    .st-inv-totals { min-width: 270px; }
    .st-inv-row { display: flex; justify-content: space-between; gap: 16px; padding: 4px 0; font-size: 12px; }
    .st-inv-grand { margin-top: 6px; padding-top: 8px; border-top: 2px solid #0e141d; font-size: 16px; font-weight: 900; color: #0e141d; }
    .st-inv-grand-bs { font-size: 14px; font-weight: 800; color: #2d7a1a; }
    .st-inv-note { margin-top: 18px; text-align: center; font-size: 11px; color: #6b7688; }
  </style>
</head>
<body>
  ${el.outerHTML}
</body>
</html>`)
  win.document.close()

  const imgs = Array.from(win.document.images)
  const triggerPrint = () => {
    win.focus()
    win.print()
    win.close()
  }

  if (imgs.length === 0) {
    setTimeout(triggerPrint, 200)

    return
  }

  let loaded = 0
  const done = () => {
    loaded++
    if (loaded >= imgs.length)
      setTimeout(triggerPrint, 150)
  }

  imgs.forEach(img => {
    if (img.complete)
      done()
    else {
      img.addEventListener('load', done)
      img.addEventListener('error', done)
    }
  })
}

onMounted(() => {
  fetchCurrency()
  querySelections('')
  loadClientsList('')
})

const loadClientsList = async (q = '') => {
  try {
    const resp = await $api(`sales/search_client?search=${encodeURIComponent(q || '')}`, {
      method: 'GET',
    })

    list_clients.value = resp.clients || []
  }
  catch (err) {
    console.error(err)
  }
}

    const isClientSearchDialogVisible = ref(false);
    const isClientFinalAddDialogVisible = ref(false);
    const isClientCompanyAddDialogVisible = ref(false);

    const description = ref(null);
    const date_emision = ref(null);
    const warehouses = ref([]);
    const warehouse_id = ref(null);
    const search_client = ref(null);
    const list_clients = ref([]);
    const client_selected = ref(null);
    const warning_client = ref(null);

    const units = ref([]);
    const unit_id = ref(null);
    const quantity = ref(0);
    const price_unit = ref(0);
    const is_gift = ref(1);
    const discount = ref(0);
    
    const sale_details = ref([]);
    const igv_total = ref(0);
    const discount_total = ref(0);
    const subtotal_original = ref(0);
    const total_all = ref(0);

    const payments = ref([]);
    const method_payment = ref(null);
    const amount = ref(0);
    const payment_total = ref(0);
    const warning_payment = ref(null);

    const warning_sale = ref(null);
    const success_sale = ref(null);
    // BUSQUEDA DE PRODUCTO
    const loading = ref(false)
    const search_product = ref()
    const select_product = ref(null)
    const items = ref([]);
    const warning_warehouse = ref(null);
    const warning_client_product = ref(null);
    const querySelections = (query = '') => {
        loading.value = true

        setTimeout(async () => {
            try {
                const q = typeof query === 'string' ? query.trim() : ''
                const resp = await $api("sales/search_product?search=" + encodeURIComponent(q), {
                    method: 'GET',
                    onResponseError({ response }) {
                        console.log(response?._data?.error)
                    },
                })

                items.value = resp.products?.data || []
            } catch (error) {
                console.log(error)
            } finally {
                loading.value = false
            }
        }, 250)
    }

    watch(search_product, query => {
        warning_warehouse.value = null
        warning_client_product.value = null
        querySelections(query || '')
    })
    watch(select_product, value => {
        if (value) {
            units.value = value.warehouses.filter((warehouse) => warehouse.warehouse_id == warehouse_id.value).map((wh) => {
                return {
                    id: wh.unit_id,
                    name: wh.unit.name,
                };
            });
            cleanFieldProducts();
            if (units.value.length > 0) {
                unit_id.value = units.value[0].id;
            }
        }
    })
    watch(warehouse_id, value => {
        if (select_product.value) {
            units.value = select_product.value.warehouses.filter((warehouse) => warehouse.warehouse_id == value).map((wh) => {
                return {
                    id: wh.unit_id,
                    name: wh.unit.name,
                };
            });
            cleanFieldProducts();
            if (units.value.length > 0) {
                unit_id.value = units.value[0].id;
            }
        }
    })
    watch(unit_id, value => {
        if(!value || !select_product.value){
            return;
        }
        if(is_gift.value == 2){
            price_unit.value = 0;
            discount.value = 0;
            return;
        }
        let UNIT_SELECTED = value;
        let TYPE_CLIENT = client_selected.value ? client_selected.value.type_client : 1;
        let AUTH_USER = JSON.parse(localStorage.getItem("user") || '{}');
        // BUSQUEDA DE PRECIO CON LA SUCURSAL DEL USUARIO AUTENTICADO
        let PRICE_SELECTED = select_product.value.wallets.find((wallet) => wallet.type_client == TYPE_CLIENT 
                                                                    && wallet.unit_id == UNIT_SELECTED &&
                                                                wallet.sucursale_id == AUTH_USER.sucursale_id);
        console.log(PRICE_SELECTED);
        if(PRICE_SELECTED){
            price_unit.value = PRICE_SELECTED.price;
        }else{
            // BUSQUEDA DE PRECIO CON LA SUCURSAL NULA
            let PRICE_SELECTED = select_product.value.wallets.find((wallet) => wallet.type_client == TYPE_CLIENT 
                                                                    && wallet.unit_id == UNIT_SELECTED &&
                                                                wallet.sucursale_id == null);
            if(PRICE_SELECTED){
                price_unit.value = PRICE_SELECTED.price;
            }else{
                // EN CASO DE QUE NO HALLA UN PRECIO MULTIPLE ENCONTRADO
                price_unit.value = TYPE_CLIENT == 1 ? select_product.value.price_general : select_product.value.price_company;
            }
        }
    })
    watch(is_gift,value => {
        console.log(value);
        if(value == 2){
            price_unit.value = 0;
            discount.value = 0;
        }else{
            if(select_product.value){
                let UNIT = unit_id.value;
                unit_id.value = "";
                setTimeout(() => {
                    unit_id.value = UNIT;
                }, 25);
            }
        }
    })
    // FIN DE BUSQUEDA DE PRODUCTO

    const radioContent = [
        {
            title: 'Venta',
            desc: 'Registra cobro, pago y descuenta stock del almacén.',
            value: '1',
            icon: 'ri-shopping-cart-line',
        },
        {
            title: 'Cotización',
            desc: 'Presupuesto para el cliente sin descontar inventario.',
            value: '2',
            icon: 'ri-file-list-3-line',
        },
    ]

    const selectedRadio = ref('1')

    watch(selectedRadio,value => {
        console.log(value);
        if(value == 2){
            payments.value = [];
            cleanFieldPayment();
            payment_total.value = 0;
        }
    })

    const config = async() => {
        try {
            const resp = await $api("sales/config",{
                method: 'GET',
                onResponseError({response}){
                    console.log(response._data.error);
                }
            })
            console.log(resp);
            date_emision.value = resp.today;
            let USER_AUTENTICATE = JSON.parse(localStorage.getItem("user") || '{}');
            if (USER_AUTENTICATE?.sucursale_id) {
                warehouses.value = resp.warehouses.filter((warehouse) => warehouse.sucursale_id == USER_AUTENTICATE.sucursale_id);
            } else {
                warehouses.value = resp.warehouses || [];
            }
            if (!warehouse_id.value && warehouses.value.length > 0) {
                warehouse_id.value = warehouses.value[0].id;
            }
        } catch (error) {
            console.log(error);
        }
    }

    const searchClient = async () => {
        isClientSearchDialogVisible.value = false;
        client_selected.value = null;
        warning_client.value = null;
        try {
            const resp = await $api("sales/search_client?search="+(search_client.value ? search_client.value : ''),{
                method: 'GET',
                onResponseError({response}){
                    console.log(response._data.error);
                }
            })
            console.log(resp);
            list_clients.value = resp.clients;
            if(list_clients.value.length == 1){
                selectedClient(list_clients.value[0]);
            }else{
                if(list_clients.value.length == 0){
                    warning_client.value = 'No se encontro ninguna coincidencia';
                }
                setTimeout(() => {
                    isClientSearchDialogVisible.value = true;
                }, 25);
            }
        } catch (error) {
            console.log(error);
        }
    }

    const addNewClient = (NewClient) => {
        console.log(NewClient);
        selectedClient(NewClient);
    }
    const selectedClient = (Client) => {
        console.log(Client);
        client_selected.value = Client;
        search_client.value = Client.full_name;
        cleanFieldProducts();
    }
    const cleanFieldProducts = () => {
        price_unit.value = 0;
        unit_id.value = '';
        is_gift.value = 1;
        discount.value = 0;
        quantity.value = 0;
    }

    const addProduct = () => {
        warning_warehouse.value = null;
        const effectiveUnitId = unit_id.value || units.value[0]?.id || select_product.value?.warehouses?.[0]?.unit_id || 1;
        unit_id.value = effectiveUnitId;
        if(is_gift.value == 1 && (!price_unit.value || price_unit.value == 0)){
            setTimeout(() => {
                warning_warehouse.value = "Es necesario ingresar un precio";
            }, 25);
            return;
        }
        if(!quantity.value || quantity.value == 0){
            setTimeout(() => {
                warning_warehouse.value = "Es necesario ingresar una cantidad";
            }, 25);
            return;
        }
        if(is_gift.value == 2){
            price_unit.value = 0;
            discount.value = 0;
        }

        let UNIT_SELECTED = units.value.find((unit) => unit.id == effectiveUnitId) || { id: effectiveUnitId, name: 'Unidad' };
        let IGV = 0;
        if(select_product.value.tax_selected == 2){
            IGV = 0;
        }else{
            IGV = Number(price_unit.value) * (select_product.value.importe_iva*0.01);
        }
        let SUBTOTAL = Number(price_unit.value) - Number(discount.value) + IGV;

        let EXIST_PRODUCT_UNIT = sale_details.value.find((sale_detail) => sale_detail.product.id == select_product.value.id 
                                                                            && sale_detail.unit_id == unit_id.value);

        if(EXIST_PRODUCT_UNIT){
            setTimeout(() => {
                warning_warehouse.value = "El producto y la unidad ya existe en el detalle, seleccione otro";
            }, 25);
            return;
        }

        if(select_product.value.is_discount == 2){
            let MAX_DISCOUNT = select_product.value.max_discount*0.01 * Number(price_unit.value);//EL DESCUENTO MAXIMO
            if(MAX_DISCOUNT < Number(discount.value)){
                setTimeout(() => {
                    warning_warehouse.value = "El descuento maximo del producto es : $" + MAX_DISCOUNT;
                }, 25);
                return;
            }
        }
        if(selectedRadio.value == 1 && select_product.value.disponibilidad == 2){
            let WAREHOUSE_PRODUCT = select_product.value.warehouses;
            let WAREHOUSE_SELECTED = WAREHOUSE_PRODUCT.find(warehouse => warehouse.warehouse_id == warehouse_id.value &&
                                                                            warehouse.unit_id == unit_id.value);
            if(WAREHOUSE_SELECTED){
                if(parseInt(WAREHOUSE_SELECTED.stock) < parseInt(quantity.value)){
                    setTimeout(() => {
                        warning_warehouse.value = "El stock disponibible de este producto es " + WAREHOUSE_SELECTED.stock;
                    }, 25);
                    return;
                }
            }
        }
        sale_details.value.push({
            product: select_product.value,
            unit_id: unit_id.value,
            unit:UNIT_SELECTED,
            warehouse_id: warehouse_id.value,
            price: price_unit.value,
            quantity: quantity.value,
            discount: discount.value,
            is_gift: is_gift.value,
            igv: IGV.toFixed(2),
            subtotal: SUBTOTAL.toFixed(2),
            total:(SUBTOTAL * parseInt(quantity.value)).toFixed(2),
        });
        console.log(sale_details.value);
        setTimeout(() => {
            reportDetail();
            cleanFieldProducts();
        }, 25);
    }

    const reportDetail = () => {

        // 1. SUMA TOTAL DE IMPUESTO
        
        igv_total.value = sale_details.value.reduce((sum,sale_detail) => sum + (Number(sale_detail.igv)*Number(sale_detail.quantity)),0);

        // 2. SUM TOTAL DE DESCUENTO

        discount_total.value = sale_details.value.reduce((sum,sale_detail) => sum + (Number(sale_detail.discount)*Number(sale_detail.quantity)),0);

        // 3. EL SUBTOTAL ORIGINAL

        subtotal_original.value = sale_details.value.reduce((sum,sale_detail) => sum +
                                                        ((Number(sale_detail.price)) * Number(sale_detail.quantity))
                                                    ,0);// + Number(sale_detail.igv)

        // 4. EL TOTAL

        total_all.value = sale_details.value.reduce((sum,sale_detail) => sum + Number(sale_detail.total),0);

    }
    const deleteDetail = (index) => {
        warning_warehouse.value = null;
        let TOTAL_DELETE = sale_details.value[index].total;

        if((total_all.value - TOTAL_DELETE) < payment_total.value){
            setTimeout(() => {
                warning_warehouse.value = "No se eliminar este producto porque el pago cancelado es mayor";
            }, 25);
            return;
        }

        sale_details.value.splice(index,1);
        setTimeout(() => {
            reportDetail();
        }, 25);
    }

    const addPayment = () => {
        warning_payment.value = null;
        if(!method_payment.value){
            setTimeout(() => {
                warning_payment.value = "El metodo de pago se tiene que seleccionar";
            }, 25);
            return;
        }
        if(amount.value == 0){
            setTimeout(() => {
                warning_payment.value = "El monto de pago debe ser mayor a 0";
            }, 25);
            return;
        }
        if(total_all.value == 0){
            setTimeout(() => {
                warning_payment.value = "El total de la venta debe ser mayor a 0 para añadir un pago";
            }, 25);
            return;
        }
        if((Number(payment_total.value) + Number(amount.value)) > Number(total_all.value)){
            setTimeout(() => {
                warning_payment.value = "El total pagado no puede ser mayor al total de la venta";
            }, 25);
            return;
        }
        payments.value.unshift({
            method_payment: method_payment.value,
            amount:Number(amount.value),
        });
        paymentTotal();
        cleanFieldPayment();
    }

    const deletePayment = (index) => {
        payments.value.splice(index,1);
        paymentTotal();
    }

    const paymentTotal = () => {
        payment_total.value = payments.value.reduce((sum,payment) => sum + payment.amount,0);
    }
    const cleanFieldPayment = () => {
        method_payment.value = '';
        amount.value = 0;
    }

    const cleanFieldForm = () => {
        payments.value = [];
        description.value = '';
        sale_details.value = [];
        warehouse_id.value = '';
        client_selected.value = null;
        search_client.value = '';
        total_all.value = 0;
        igv_total.value = 0;
        subtotal_original.value = 0;
        discount_total.value = 0;
        payment_total.value = 0;
        cleanFieldPayment();
        cleanFieldProducts();
    }

    const pendingSaleData = ref(null)
    const pendingInvoiceSnapshot = ref(null)
    const submittingSale = ref(false)

    const submitPendingSale = async (withInvoice) => {
        if (!pendingSaleData.value)
            return
        submittingSale.value = true
        warning_sale.value = null
        try {
            const resp = await $api("sales", {
                method: 'POST',
                body: pendingSaleData.value,
                onResponseError({ response }) {
                    warning_sale.value = response?._data?.error || 'Error al registrar la venta'
                },
            })

            success_sale.value = 'La VENTA se ha registrado correctamente'
            if (withInvoice && pendingInvoiceSnapshot.value) {
                lastInvoice.value = {
                    ...pendingInvoiceSnapshot.value,
                    id: resp.sale_id || '—',
                }
                showInvoiceChoiceDialog.value = false
                showInvoicePreviewDialog.value = true
            } else {
                showInvoiceChoiceDialog.value = false
            }

            pendingSaleData.value = null
            pendingInvoiceSnapshot.value = null
            cleanFieldForm()
        } catch (error) {
            console.log(error)
        } finally {
            submittingSale.value = false
        }
    }

    const store = async() => {
        try {
            warning_sale.value = null;success_sale.value = null;
            if(sale_details.value.length == 0){
                setTimeout(() => {
                    warning_sale.value = "En necesario agregar un producto al detallado";
                }, 25);
                return;
            }
            if(!warehouse_id.value){
                setTimeout(() => {
                    warning_sale.value = "En necesario seleccionar un almacen para la venta";
                }, 25);
                return;
            }
            if(!client_selected.value){
                setTimeout(() => {
                    warning_sale.value = "En necesario seleccionar un cliente para la venta";
                }, 25);
                return;
            }
            if(selectedRadio.value == 1){
                if(payments.value.length == 0){
                    setTimeout(() => {
                        warning_sale.value = "En necesario dar un adelanto para la venta";
                    }, 25);
                    return;
                }
            }
            //1 es pendiente , 2 es parcial y 3 es completo
            let STATE_PAYMENT = 1;
            if(selectedRadio.value == 1){
                if(payment_total.value != total_all.value){
                    STATE_PAYMENT = 2;
                }
                if(payment_total.value == total_all.value){
                    STATE_PAYMENT = 3;
                }
            }
            let data = {
                client_id: client_selected.value.id,
                type_client: client_selected.value.type_client,
                discount: discount_total.value,
                subtotal: subtotal_original.value,
                total: total_all.value,
                igv: igv_total.value,
                state_sale: selectedRadio.value,
                state_payment: STATE_PAYMENT,
                debt: total_all.value - payment_total.value,
                paid_out: payment_total.value,
                // date_validation,LA FECHA EN LA QUE LA COTIZACION PASA A VENTA
                // date_pay_complete,LA FECHA EN LA QUE SE PAGA TODO
                description: description.value,
                sale_details: sale_details.value,
                payments: payments.value,
            }

            if (selectedRadio.value == 1) {
                pendingSaleData.value = data
                pendingInvoiceSnapshot.value = {
                    id: '—',
                    date: date_emision.value || new Date().toISOString().slice(0, 10),
                    warehouse: warehouses.value.find(w => w.id == warehouse_id.value)?.name || 'Principal',
                    client: {
                        name: client_selected.value?.full_name || 'Cliente',
                        document: client_selected.value?.n_document || '—',
                        phone: client_selected.value?.phone || '—',
                    },
                    details: sale_details.value.map(d => ({
                        title: d.product?.title || 'Producto',
                        sku: d.product?.sku || '',
                        quantity: Number(d.quantity || 0),
                        price: Number(d.price || 0),
                        subtotal: Number(d.subtotal || 0),
                        total: Number(d.total || 0),
                    })),
                    payments: payments.value.map(p => ({ ...p })),
                    subtotal: Number(subtotal_original.value || 0),
                    discount: Number(discount_total.value || 0),
                    igv: Number(igv_total.value || 0),
                    total: Number(total_all.value || 0),
                    paid: Number(payment_total.value || 0),
                    debt: Math.max(0, Number(total_all.value || 0) - Number(payment_total.value || 0)),
                    rate: Number(currency.effective_rate || currency.bcv_rate || 0),
                    note: description.value || '',
                }
                showInvoiceChoiceDialog.value = true
                return
            }

            await $api("sales",{
                method:'POST',
                body:data,
                onResponseError({response}){
                    warning_sale.value = response._data.error;
                }
            })
            success_sale.value = 'La COTIZACIÓN se ha registrado correctamente';
            cleanFieldForm();
        } catch (error) {
            console.log(error);
        }
    }
    onMounted(() => {
        config();  
    })
    definePage({ meta: { permission: 'register_sale', } });
</script>
<template>
    <div>
        <div class="d-flex flex-wrap justify-space-between gap-4 mb-6">
            <div class="d-flex flex-column justify-center">
                <h4 class="text-h4 mb-1">
                    🛍️ Registrar Nueva Venta/Cotización
                </h4>
                <p class="text-body-1 mb-0">
                    Selecciona el tipo de documento y agrega los productos
                </p>
            </div>
        </div>

        <VCard class="mb-6 pa-4">
            <VRow>
                <VCol
                    v-for="opt in radioContent"
                    :key="opt.value"
                    cols="12"
                    sm="6"
                >
                    <button
                        type="button"
                        class="w-100 text-start rounded-lg pa-4 d-flex align-center gap-4 st-doc-option"
                        :class="{ 'is-active': selectedRadio == opt.value }"
                        @click="selectedRadio = opt.value"
                    >
                        <VAvatar
                            size="46"
                            rounded="lg"
                            :color="selectedRadio == opt.value ? 'primary' : 'secondary'"
                            :variant="selectedRadio == opt.value ? 'flat' : 'tonal'"
                        >
                            <VIcon
                                :icon="opt.icon"
                                size="24"
                            />
                        </VAvatar>

                        <div class="flex-grow-1">
                            <div class="text-subtitle-1 font-weight-bold text-high-emphasis">
                                {{ opt.title }}
                            </div>
                            <div class="text-caption text-medium-emphasis">
                                {{ opt.desc }}
                            </div>
                        </div>

                        <VIcon
                            :icon="selectedRadio == opt.value ? 'ri-checkbox-circle-fill' : 'ri-checkbox-blank-circle-line'"
                            :color="selectedRadio == opt.value ? 'primary' : 'secondary'"
                            size="24"
                        />
                    </button>
                </VCol>
            </VRow>
        </VCard> 
        <VCard
          class="mb-6"
        >
            <VCardText>
                <VRow>
                    <VCol cols="3">
                        <AppDateTimePicker
                            v-model="date_emision"
                            label="Fecha de Emision"
                            placeholder="Seleccionar fecha"
                        />
                    </VCol>
                    <VCol cols="3">
                        <VSelect
                            :items="warehouses"
                            item-title="name"
                            item-value="id"
                            placeholder="Seleccionar"
                            v-model="warehouse_id"
                            label="Almacenes"
                        />
                    </VCol>
                    <VCol cols="4">
                        <VRow>
                            <VCol cols="12">
                                <VAutocomplete
                                    v-model="client_selected"
                                    :items="list_clients"
                                    item-title="full_name"
                                    item-value="id"
                                    return-object
                                    label="Cliente"
                                    placeholder="Seleccionar o buscar cliente..."
                                    prepend-inner-icon="ri-user-6-line"
                                    clearable
                                    @update:search="val => loadClientsList(val || '')"
                                />
                            </VCol>
                            <VCol cols="12 py-0" v-if="client_selected">
                                <span> <b>Cliente:</b> {{ client_selected.full_name }} </span>
                                <br>
                                <span> <b>N° Documento:</b> {{ client_selected.n_document }} </span>
                            </VCol>
                            <VCol cols="12 py-0" v-if="warning_client">
                                <VAlert
                                    closable
                                    close-label="Cerrar alerta"
                                    color="warning"
                                >
                                {{ warning_client }}
                                </VAlert>
                            </VCol>
                        </VRow>
                    </VCol>
                    <VCol cols="2" class="d-flex align-center">
                        <VBtn
                            color="primary"
                            variant="tonal"
                            title="Agregar Cliente"
                            @click="isClientFinalAddDialogVisible = !isClientFinalAddDialogVisible"
                        >
                            <VIcon icon="ri-user-add-line" />
                        </VBtn>
                    </VCol>
                </VRow>
            </VCardText>
        </VCard>

        <VCard
          class="mb-6"
        >
            <VCardText>
                <VRow>
                    <VCol cols="7">
                        <VRow>
                            <VCol cols="12">
                                <VAutocomplete
                                    v-model="select_product"
                                    v-model:search="search_product"
                                    :loading="loading"
                                    :items="items"
                                    item-title="title"
                                    item-value="id"
                                    return-object
                                    placeholder="Buscar producto..."
                                    label="¿Que agregamos?"
                                    variant="underlined"
                                    :menu-props="{ maxHeight: '200px' }"
                                />
                            </VCol>
                            <VCol cols="12" v-if="warning_warehouse">
                                <VAlert
                                    closable
                                    close-label="Cerrar alerta"
                                    color="warning"
                                >
                                {{ warning_warehouse }}
                                </VAlert>
                            </VCol>
                            <VCol cols="12" v-if="warning_client_product">
                                <VAlert
                                    closable
                                    close-label="Cerrar alerta"
                                    color="warning"
                                >
                                {{ warning_client_product }}
                                </VAlert>
                            </VCol>
                        </VRow>


                    </VCol>
                    <VCol cols="5">
                        <VRow>
                            <VCol cols="10">
                                <VRow>
                                    <VCol
                                        cols="4"
                                        class="d-none"
                                    >
                                        <VSelect
                                            :items="units"
                                            item-title="name"
                                            item-value="id"
                                            placeholder="Seleccionar"
                                            v-model="unit_id"
                                            label="Unidades"
                                        />
                                    </VCol>
                                    <VCol cols="4">
                                        <VTextField
                                            label="Precio"
                                            type="number"
                                            v-model="price_unit"
                                            placeholder=""
                                            :disabled="is_gift == 2 ? true : null"
                                        />
                                    </VCol>
                                    
                                    <VCol cols="4">
                                        <VTextField
                                            label="Cantidad"
                                            type="number"
                                            v-model="quantity"
                                            placeholder=""
                                        />
                                    </VCol>

                                    <VCol cols="4" v-if="select_product && select_product.is_gift == 2">
                                        <p class="my-0">¿Regalo?</p>
                                        <VCheckbox
                                        label="SI"
                                        value="2"
                                        v-model="is_gift"
                                        />
                                    </VCol>
                                    <VCol cols="4" v-if="select_product && select_product.is_discount == 2">
                                        <VTextField
                                            label="Descuento"
                                            type="number"
                                            v-model="discount"
                                            placeholder=""
                                            :disabled="is_gift == 2 ? true : null"
                                        />
                                    </VCol>
                                </VRow>
                            </VCol>
                            <VCol cols="2">
                                <VBtn color="primary" @click="addProduct()">
                                    <VIcon icon="ri-add-circle-line" />
                                </VBtn>
                            </VCol>
                        </VRow>
                    </VCol>
                </VRow>
            </VCardText>
        </VCard>

        <VCard
          class="mb-6"
        >
            <VCardText>
                <VRow>
                    <VCol cols="12">
                        <VTable>
                            <thead>
                                <tr>
                                    <th class="text-uppercase">
                                        Producto
                                    </th>
                                    <th class="text-uppercase">
                                        Precio Unitario
                                    </th>
                                    <th class="text-uppercase">
                                        Cantidad
                                    </th>
                                    <th class="text-uppercase">
                                        Descuento
                                    </th>
                                    <th class="text-uppercase">
                                        Impuesto
                                    </th>
                                    <th class="text-uppercase">
                                        Subtotal
                                    </th>
                                    <th class="text-uppercase">
                                        Total
                                    </th>
                                    <th class="text-uppercase">
                                        Acción
                                    </th>
                                </tr>
                            </thead>

                            <tbody>
                                <tr v-for="(sale_detail, index) in sale_details" :key="index">
                                    <td>
                                        {{ sale_detail.product.title }}
                                    </td>
                                    <td style="white-space: nowrap;">
                                       $ {{ sale_detail.price }}
                                    </td>
                                    <td>
                                        {{ sale_detail.quantity }}
                                    </td>
                                    <td style="white-space: nowrap;">
                                       $ {{ sale_detail.discount }}
                                    </td>
                                    <td style="white-space: nowrap;">
                                        $ {{ sale_detail.igv }}
                                    </td>
                                    <td style="white-space: nowrap;">
                                        $ {{ sale_detail.subtotal }}
                                    </td>
                                    <td style="white-space: nowrap;">
                                        $ {{ sale_detail.total }}
                                    </td>
                                    <td>
                                        <IconBtn
                                            size="small"
                                            @click="deleteDetail(index)"
                                        >
                                            <VIcon icon="ri-delete-bin-line" />
                                        </IconBtn>
                                    </td>
                                </tr>
                            </tbody>
                        </VTable>
                    </VCol>
                    <VCol cols="7">

                    </VCol>
                    <VCol cols="5">
                        <table style="width: 100%;">
                            <tr>
                                <td>Impuestos</td>
                                <td>$ {{ igv_total }}</td>
                            </tr>
                            <tr>
                                <td>Descuento</td>
                                <td>$ {{ discount_total }}</td>
                            </tr>
                            <tr>
                                <td>SubTotal</td>
                                <td>$ {{ subtotal_original }}</td>
                            </tr>
                            <tr>
                                <td>Total ({{ currency.base_currency || 'USD' }})</td>
                                <td>
                                    <strong>$ {{ total_all }}</strong>
                                    <CurrencyBadge :amount="total_all" />
                                </td>
                            </tr>
                        </table>
                    </VCol>
                </VRow>
            </VCardText>
        </VCard>

        <VCard
          class="mb-6"
        >
            <VCardText>
                <VRow>
                    <VCol cols="8" v-if="selectedRadio == 1">
                        <VRow>
                            <VCol cols="4">
                                <VSelect
                                    placeholder="Seleccionar"
                                    label="Metodos de Pago"
                                    :items="[
                                        'EFECTIVO',
                                        'DEPOSITO',
                                        'TRANSFERENCIA',
                                        'YAPE',
                                        'PLIN'
                                    ]"
                                    v-model="method_payment"
                                >
                                </VSelect>
                            </VCol>
                            <VCol cols="4">
                                <VTextField
                                    label="Monto"
                                    type="number"
                                    v-model="amount"
                                    placeholder=""
                                />
                            </VCol>
                            <VCol cols="4">
                                <VBtn color="primary" @click="addPayment()">
                                    <VIcon icon="ri-add-circle-line" />
                                </VBtn>
                            </VCol>
                            <VCol cols="12" v-if="warning_payment">
                                <VAlert
                                    closable
                                    close-label="Cerrar alerta"
                                    color="warning"
                                >
                                {{ warning_payment }}
                                </VAlert>
                            </VCol>
                        </VRow>
                        <VRow>
                            <VCol cols="10">
                                <VTable>
                                    <thead>
                                        <tr>
                                            <th class="text-uppercase">
                                                Metodo de Pago
                                            </th>
                                            <th class="text-uppercase">
                                                Monto
                                            </th>
                                            <th class="text-uppercase">
                                                Acción
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="(payment, index) in payments" :key="index">
                                            <td>
                                                {{ payment.method_payment }}
                                            </td>
                                            <td>
                                                $ {{ payment.amount }}
                                            </td>
                                            <td>
                                                <IconBtn
                                                    size="small"
                                                    @click="deletePayment(index)"
                                                >
                                                    <VIcon icon="ri-delete-bin-line" />
                                                </IconBtn>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td>Total</td>
                                            <td>$ {{ payment_total }}</td>
                                            <td></td>
                                        </tr>
                                        <tr>
                                            <td>Deuda</td>
                                            <td>$ {{ (total_all - payment_total).toFixed(2) }}</td>
                                            <td></td>
                                        </tr>
                                    </tbody>
                                </VTable>
                            </VCol>
                        </VRow>
                    </VCol>
                    <VCol cols="4">
                        <VTextarea
                            label="Descripción"
                            placeholder=""
                            v-model="description"
                        />
                    </VCol>
                    <VCol cols="12" v-if="warning_sale">
                        <VAlert
                            closable
                            close-label="Cerrar alerta"
                            color="warning"
                        >
                        {{ warning_sale }}
                        </VAlert>
                    </VCol>
                    <VCol cols="12" v-if="success_sale">
                        <VAlert
                            closable
                            close-label="Cerrar alerta"
                            color="success"
                        >
                        {{ success_sale }}
                        </VAlert>
                    </VCol>
                    <VCol cols="12">
                        <VBtn block @click="store">
                        Crear {{ selectedRadio == 1 ? 'Ventas' : 'Cotizacion' }}
                        </VBtn>
                    </VCol>
                </VRow>
            </VCardText>
        </VCard>

        <ClientSearchDialog v-if="list_clients.length > 0 && isClientSearchDialogVisible" 
            v-model:isDialogVisible="isClientSearchDialogVisible" 
            :listClients="list_clients"
            @clientSelected="selectedClient"
        ></ClientSearchDialog>
        <ClientFinalAddDialog v-model:isDialogVisible="isClientFinalAddDialogVisible" @addClient="addNewClient"></ClientFinalAddDialog>

        <!-- Modal: ¿Generar Factura Electrónica? -->
        <VDialog
            v-model="showInvoiceChoiceDialog"
            max-width="460"
            persistent
        >
            <VCard class="pa-4 text-center">
                <VCardText>
                    <VAvatar
                        color="success"
                        variant="tonal"
                        size="64"
                        class="mb-4"
                    >
                        <VIcon
                            icon="ri-checkbox-circle-line"
                            size="38"
                        />
                    </VAvatar>
                    <h4 class="text-h5 font-weight-bold mb-2">
                        Confirmar registro de venta
                    </h4>
                    <p class="text-body-2 mb-6">
                        ¿Deseas generar la factura electrónica con conversión BCV y código QR al registrar la venta?
                    </p>
                    <div class="d-flex flex-column gap-3">
                        <VBtn
                            block
                            color="primary"
                            size="large"
                            prepend-icon="ri-file-text-line"
                            :loading="submittingSale"
                            @click="submitPendingSale(true)"
                        >
                            Generar Factura Electrónica
                        </VBtn>
                        <VBtn
                            block
                            variant="outlined"
                            color="secondary"
                            :loading="submittingSale"
                            @click="submitPendingSale(false)"
                        >
                            No Generar Factura
                        </VBtn>
                    </div>
                </VCardText>
            </VCard>
        </VDialog>

        <!-- Modal: Vista Previa Profesional de Factura Electrónica (Imprimible) -->
        <VDialog
            v-model="showInvoicePreviewDialog"
            max-width="760"
        >
            <VCard v-if="lastInvoice">
                <VCardTitle class="d-flex align-center justify-space-between pa-4 no-print">
                    <span class="font-weight-bold">Factura Electrónica #{{ lastInvoice.id }}</span>
                    <div class="d-flex gap-2">
                        <VBtn
                            color="primary"
                            prepend-icon="ri-printer-line"
                            @click="printInvoice"
                        >
                            Imprimir
                        </VBtn>
                        <IconBtn @click="showInvoicePreviewDialog = false">
                            <VIcon icon="ri-close-line" />
                        </IconBtn>
                    </div>
                </VCardTitle>
                <VDivider class="no-print" />
                <VCardText class="pa-0">
                    <div
                        id="st-invoice-print"
                        class="st-invoice-sheet"
                    >
                        <div class="st-inv-header">
                            <div>
                                <img
                                    :src="supertronickDarkLogo"
                                    alt="Supertronick"
                                    class="st-inv-logo"
                                >
                                <div class="st-inv-tag">ELITE SOUND • FACTURA ELECTRÓNICA</div>
                                <div class="st-inv-meta">Almacén: {{ lastInvoice.warehouse }}</div>
                            </div>
                            <div class="st-inv-right">
                                <div class="st-inv-num">N° {{ String(lastInvoice.id).padStart(6, '0') }}</div>
                                <div class="st-inv-meta">Fecha: {{ lastInvoice.date }}</div>
                            </div>
                        </div>

                        <div class="st-inv-client">
                            <div><strong>Cliente:</strong> {{ lastInvoice.client.name }}</div>
                            <div><strong>Cédula:</strong> {{ lastInvoice.client.document }}</div>
                            <div><strong>Teléfono:</strong> {{ lastInvoice.client.phone }}</div>
                        </div>

                        <table class="st-inv-table">
                            <thead>
                                <tr>
                                    <th>Producto</th>
                                    <th class="text-center">Cant.</th>
                                    <th class="text-right">P. Unit (USD / Bs.)</th>
                                    <th class="text-right">Total (USD / Bs.)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="(item, idx) in lastInvoice.details"
                                    :key="idx"
                                >
                                    <td>
                                        <strong>{{ item.title }}</strong>
                                    </td>
                                    <td class="text-center">{{ item.quantity }}</td>
                                    <td class="text-right">
                                        <div>{{ toUsd(item.price) }}</div>
                                        <div class="st-inv-bs">{{ toBs(item.price) }}</div>
                                    </td>
                                    <td class="text-right">
                                        <div><strong>{{ toUsd(item.total) }}</strong></div>
                                        <div class="st-inv-bs">{{ toBs(item.total) }}</div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>

                        <div class="st-inv-footer">
                            <div class="st-inv-qr">
                                <img
                                    src="https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=https%3A%2F%2Fsupertronick.com"
                                    alt="QR Supertronick"
                                >
                                <div class="st-inv-qr-text">
                                    Escanea para visitar<br><strong>supertronick.com</strong>
                                </div>
                            </div>

                            <div class="st-inv-totals">
                                <div class="st-inv-row">
                                    <span>Subtotal</span>
                                    <span>{{ toUsd(lastInvoice.subtotal) }} ({{ toBs(lastInvoice.subtotal) }})</span>
                                </div>
                                <div
                                    v-if="lastInvoice.discount > 0"
                                    class="st-inv-row"
                                >
                                    <span>Descuento</span>
                                    <span>- {{ toUsd(lastInvoice.discount) }}</span>
                                </div>
                                <div class="st-inv-row st-inv-grand">
                                    <span>TOTAL USD</span>
                                    <span>{{ toUsd(lastInvoice.total) }}</span>
                                </div>
                                <div class="st-inv-row st-inv-grand-bs">
                                    <span>TOTAL BS. (BCV)</span>
                                    <span>{{ toBs(lastInvoice.total) }}</span>
                                </div>
                                <div class="st-inv-row">
                                    <span>Pagado</span>
                                    <span>{{ toUsd(lastInvoice.paid) }} / {{ toBs(lastInvoice.paid) }}</span>
                                </div>
                                <div
                                    v-if="lastInvoice.debt > 0"
                                    class="st-inv-row"
                                >
                                    <span>Saldo pendiente</span>
                                    <span>{{ toUsd(lastInvoice.debt) }} / {{ toBs(lastInvoice.debt) }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="st-inv-note">
                            {{ lastInvoice.note || 'Gracias por su compra en Supertronick — Elite Sound.' }}
                        </div>
                    </div>
                </VCardText>
            </VCard>
        </VDialog>
    </div>
</template>
<style>
.custom-radio-icon{
    padding: 0.2rem !important;
}
.st-invoice-sheet {
    background: #ffffff;
    color: #141923;
    padding: 32px;
    font-family: Arial, sans-serif;
}
.st-inv-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    border-bottom: 3px solid #83de5f;
    padding-bottom: 16px;
    margin-bottom: 20px;
}
.st-inv-logo {
    height: 42px;
    width: auto;
    display: block;
    margin-bottom: 6px;
}
.st-inv-tag {
    font-size: 11px;
    font-weight: 700;
    color: #3a8b24;
    letter-spacing: 0.12em;
}
.st-inv-right {
    text-align: right;
}
.st-inv-num {
    font-size: 18px;
    font-weight: 800;
    color: #0e141d;
}
.st-inv-meta {
    font-size: 12px;
    color: #556070;
    margin-top: 2px;
}
.st-inv-rate {
    margin-top: 6px;
    display: inline-block;
    padding: 3px 10px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 700;
    background: #eaf9e4;
    color: #216112;
}
.st-inv-client {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
    background: #f5f7fa;
    padding: 12px 16px;
    border-radius: 8px;
    font-size: 13px;
    margin-bottom: 20px;
}
.st-inv-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 24px;
    font-size: 13px;
}
.st-inv-table th {
    background: #0e141d;
    color: #ffffff;
    padding: 10px 12px;
    text-align: left;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.06em;
}
.st-inv-table td {
    padding: 10px 12px;
    border-bottom: 1px solid #e5e9f0;
    vertical-align: top;
}
.st-inv-sku {
    font-size: 11px;
    color: #6b7688;
}
.st-inv-bs {
    font-size: 11px;
    color: #3a8b24;
    font-weight: 600;
}
.st-inv-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 24px;
    padding-top: 12px;
    border-top: 1px solid #e5e9f0;
}
.st-inv-qr {
    display: flex;
    align-items: center;
    gap: 12px;
}
.st-inv-qr img {
    width: 104px;
    height: 104px;
    border: 1px solid #d7dde6;
    padding: 4px;
    border-radius: 8px;
    background: #fff;
}
.st-inv-qr-text {
    font-size: 12px;
    color: #445060;
    line-height: 1.4;
}
.st-inv-totals {
    min-width: 280px;
}
.st-inv-row {
    display: flex;
    justify-content: space-between;
    gap: 16px;
    padding: 4px 0;
    font-size: 13px;
}
.st-inv-grand {
    margin-top: 6px;
    padding-top: 8px;
    border-top: 2px solid #0e141d;
    font-size: 17px;
    font-weight: 900;
    color: #0e141d;
}
.st-inv-grand-bs {
    font-size: 15px;
    font-weight: 800;
    color: #2d7a1a;
}
.st-inv-note {
    margin-top: 20px;
    text-align: center;
    font-size: 11px;
    color: #6b7688;
}
@media print {
    body * {
        visibility: hidden;
    }
    #st-invoice-print,
    #st-invoice-print * {
        visibility: visible;
    }
    #st-invoice-print {
        position: fixed;
        inset: 0;
        width: 100%;
        padding: 20px;
        background: #fff;
    }
    .no-print {
        display: none !important;
    }
}
</style>