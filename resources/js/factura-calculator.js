export const round = n => Math.round((Number(n || 0) + Number.EPSILON) * 100) / 100;
export const money = n => 'S/ ' + Number(n || 0).toLocaleString('es-PE', {minimumFractionDigits:2, maximumFractionDigits:2});
export const dateToday = () => new Date().toLocaleDateString('sv-SE');
const addDays = (date, n) => { const d = new Date(date+'T12:00:00Z'); d.setUTCDate(d.getUTCDate()+n); return d.toISOString().slice(0,10); };
export function periods(inicio, fin, compartido, previous = []) {
    if (!inicio || !fin || fin < inicio) throw new Error('Completa un rango de fechas válido.');
    if ((new Date(fin)-new Date(inicio))/86400000 > 3650) throw new Error('El rango no puede superar diez años.');
    const result=[];
    for(let start=inicio; start<=fin;) {
        const end=addDays(start,29)<fin?addDays(start,29):fin;
        const old=previous.find(p=>p.fecha_inicio===start) ?? previous[result.length];
        result.push({fecha_inicio:start,fecha_fin:end,monto_original:old?.monto_original??0,incluir:old?.incluir??true});
        if(end===fin) break;
        start=addDays(end,compartido?0:1);
        if(result.length>=150) throw new Error('Máximo 150 períodos.');
    }
    return result;
}
export default (initial, costs, hasErrors=false) => ({
    data:structuredClone(initial), costs, busy:false,dirty:false,message:'',draftMessage:'',draftAvailable:false,contextVisible:false,salidaActiva:0,pagoActivo:0,inicio:'',fin:'',moneda:'PEN',tc:1,
    money,
    get saveStateLabel(){return this.message?'Error de validación':this.busy?'Guardando':this.dirty?'Cambios sin guardar':'Sin cambios pendientes';},
    get saveStateShort(){return this.message?'Error':this.busy?'Guardando':this.dirty?'Sin guardar':'Sin cambios';},
    get saveStateClass(){return this.message?'bad':this.busy||this.dirty?'warn':'good';},
    get selectedClientName(){return this.data.client_name || 'Selecciona un cliente';},
    get storageOriginal(){const value=round(this.data.almacenajes.reduce((n,a)=>n+(a.incluir?Number(a.monto_original||0):0),0));return (this.moneda==='USD'?'US$ ':'S/ ')+value.toLocaleString('es-PE',{minimumFractionDigits:2,maximumFractionDigits:2});},
    get draftKey(){return `losandes.factura.${initial.user}.${initial.id??'new'}`;},
    init(){
        this.hydrate();
        try { this.draftAvailable=!hasErrors && !!localStorage.getItem(this.draftKey); } catch {}
        this.$watch('data',()=>{this.dirty=true;clearTimeout(this.timer);this.timer=setTimeout(()=>this.saveDraft(),400);});
        this.$nextTick(()=>{
            if(!this.$refs.pageHead)return;
            this.contextObserver=new IntersectionObserver(([entry])=>{this.contextVisible=!entry.isIntersecting;document.body.classList.toggle('context-visible',this.contextVisible);},{rootMargin:'-76px 0px 0px 0px',threshold:0});
            this.contextObserver.observe(this.$refs.pageHead);
        });
        this.unload=e=>{if(this.dirty&&!this.busy){e.preventDefault();e.returnValue='';}};
        window.addEventListener('beforeunload',this.unload);
        this.invalid=e=>{if(e.target.name?.startsWith('salidas['))this.salidaActiva=Number(e.target.name.match(/\[(\d+)\]/)[1]);if(e.target.name?.startsWith('pagos['))this.pagoActivo=Number(e.target.name.match(/\[(\d+)\]/)[1]);this.message='Revisa los campos obligatorios e importes antes de guardar.';};
        this.$el.addEventListener('invalid',this.invalid,true);
    },
    destroy(){clearTimeout(this.timer);this.contextObserver?.disconnect();document.body.classList.remove('context-visible');window.removeEventListener('beforeunload',this.unload);this.$el.removeEventListener('invalid',this.invalid,true);},
    hydrate(){
        this.data.salidas ||= []; this.data.pagos ||= []; this.data.almacenajes ||= [];
        this.data.almacenajes=this.data.almacenajes.map(a=>({...a,incluir:a.incluir!==false}));
        this.inicio=this.data.almacenajes[0]?.fecha_inicio??'';
        this.fin=this.data.almacenajes.at(-1)?.fecha_fin??'';
        this.moneda=this.data.almacenajes[0]?.moneda??'PEN';
        this.tc=Number(this.data.almacenajes[0]?.tipo_cambio??1);
        this.salidaActiva=this.pagoActivo=0;
    },
    saveDraft(){if(this.busy)return;try{localStorage.setItem(this.draftKey,JSON.stringify({data:this.data,version:initial.version}));this.draftMessage='Borrador guardado en este navegador.';}catch{this.draftMessage='No se pudo guardar el borrador local.';}},
    restoreDraft(){try{const saved=JSON.parse(localStorage.getItem(this.draftKey));if(saved?.data?.user!==initial.user)throw new Error();if(saved.version!==initial.version&&!confirm('La factura cambió desde este borrador. ¿Recuperar los valores locales?'))return;this.data=saved.data;this.hydrate();this.draftAvailable=false;this.dirty=true;}catch{this.message='No se pudo recuperar el borrador.';}},
    discardDraft(){try{localStorage.removeItem(this.draftKey);}catch{}this.draftAvailable=false;this.draftMessage='Borrador descartado.';},
    get ingreso(){return round(Object.keys(this.costs.ingreso).reduce((n,k)=>n+Number(this.data['costo_ing_'+k]||0),0));},
    salidaTotal(s){return round(Object.keys(this.costs.salida).reduce((n,k)=>n+Number(s['costo_sal_'+k]||0),0));},
    get salidas(){return round(this.data.salidas.reduce((n,s)=>n+this.salidaTotal(s),0));},
    get almacenaje(){return round(this.data.almacenajes.reduce((n,a)=>n+(a.incluir?round(Number(a.monto_original)*(a.moneda==='USD'?Number(a.tipo_cambio):1)):0),0));},
    pagoPen(p){return round(Number(p.monto)*(p.moneda==='USD'?Number(p.tipo_cambio):1));},
    get pagado(){return round(this.data.pagos.reduce((n,p)=>n+this.pagoPen(p),0));},
    get total(){return round(this.ingreso+this.salidas+this.almacenaje);},
    get saldo(){return round(this.total-this.pagado);},
    get suggested(){return this.data.salidas.length?(this.saldo<=0?'CANCELADO':'ADEUDADO'):(this.pagado>0?'PAGADO':'PENDIENTE');},
    syncClientName(event){this.data.client_name=event.target.selectedOptions[0]?.textContent?.replace(' (inactivo)','')||'';},
    formatDate(value){if(!value)return '';return new Intl.DateTimeFormat('es-PE',{timeZone:'UTC',day:'2-digit',month:'2-digit',year:'numeric'}).format(new Date(value+'T12:00:00Z'));},
    periodDays(period){return Math.round((new Date(period.fecha_fin+'T12:00:00Z')-new Date(period.fecha_inicio+'T12:00:00Z'))/86400000)+1;},
    addSalida(){if(this.data.salidas.length>=150){this.message='Máximo 150 salidas.';return;}this.data.salidas.push({nro_salida:'',...Object.fromEntries(Object.keys(this.costs.salida).map(k=>['costo_sal_'+k,0]))});this.salidaActiva=this.data.salidas.length-1;},
    removeSalida(i){if(confirm('¿Eliminar esta salida y sus costos?')){this.data.salidas.splice(i,1);this.salidaActiva=Math.max(0,this.data.salidas.length-1);}},
    addPago(){this.data.pagos.push({monto:0,fecha:dateToday(),moneda:'PEN',tipo_cambio:1,notas:''});this.pagoActivo=this.data.pagos.length-1;},
    removePago(i){if(confirm('¿Eliminar este pago? El saldo se ajustará al guardar.')){this.data.pagos.splice(i,1);this.pagoActivo=Math.max(0,this.data.pagos.length-1);}},
    removePeriodo(i){if(confirm('¿Quitar este período de almacenaje y su monto?'))this.data.almacenajes.splice(i,1);},
    syncAlmacenaje(){if(this.moneda==='PEN')this.tc=1;this.data.almacenajes.forEach(a=>{a.moneda=this.moneda;a.tipo_cambio=this.moneda==='PEN'?1:this.tc;});},
    generatePeriods(){try{const result=periods(this.inicio,this.fin,this.data.almacenaje_modo_compartido,this.data.almacenajes);if(this.data.almacenajes.some(a=>Number(a.monto_original)>0&&!result.some(b=>a.fecha_inicio===b.fecha_inicio&&a.fecha_fin===b.fecha_fin))&&!confirm('El rango cambia períodos con montos. ¿Continuar conservando los importes por orden?'))return;this.data.almacenajes=result;this.syncAlmacenaje();this.message='';}catch(e){this.message=e.message;}},
    submit(e){if(this.busy){e.preventDefault();return;}if(!Number.isFinite(this.total)||this.total>99999999.99){e.preventDefault();this.message='El total excede el límite permitido.';return;}this.busy=true;clearTimeout(this.timer);},
});
