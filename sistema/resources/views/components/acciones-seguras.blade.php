<style>
/* Last cascade: buttons must not inherit text-breaking rules intended for data. */
body main#contenido table :is(a.btn,button.btn,input.btn),body main#contenido .sa-actions>.btn,body main#contenido .so-actions>.btn{white-space:nowrap!important;overflow-wrap:normal!important;word-break:normal!important;hyphens:none!important;min-inline-size:max-content!important;max-inline-size:none!important;flex-shrink:0!important;line-height:1.35!important}
body main#contenido .so-results{table-layout:auto!important;min-width:calc(720px * var(--sa-scale,1))!important}
body main#contenido .so-results-finanzas{min-width:calc(840px * var(--sa-scale,1))!important}
body main#contenido .so-results .sa-informe-action-col{width:11em!important}
body main#contenido .so-results .sa-informe-money-col{width:9em!important}
body main#contenido .so-results :is(th,td).so-action-cell{width:11em!important;min-width:11em!important;white-space:nowrap!important;overflow-wrap:normal!important;word-break:normal!important;text-align:center;vertical-align:middle}
body main#contenido .so-results .so-action-cell .btn{min-width:8em!important;width:auto!important;padding-inline:14px!important}
body main#contenido .so-table-wrap{overflow-x:auto!important;max-width:100%;min-width:0}
body main#contenido .sa-peer-list{list-style:none;padding:0;display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,230px),1fr));gap:10px}
body main#contenido .sa-peer-list li{padding:12px 14px;border:1px solid var(--line);background:var(--field);border-radius:8px;color:var(--text)}
@media(max-width:600px){body main#contenido .sa-page-heading>.btn{max-width:100%;white-space:normal;overflow-wrap:normal;word-break:normal}}
@media print{body main#contenido .so-results,body main#contenido .so-results-finanzas{min-width:0!important}body main#contenido .so-table-wrap{overflow:visible!important}}
</style>
