<style>
.sa-organizacion{min-width:0;color:var(--text)}
.sa-organizacion .so-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:14px}
.sa-organizacion .so-heading h2{margin:0 0 4px}.sa-organizacion .so-heading .sub{margin:0}
.sa-organizacion .so-selector{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:16px;align-items:end;max-width:780px}
.sa-organizacion .sa-field{display:flex;flex-direction:column;align-items:stretch;min-width:0;gap:7px;margin:0}
.sa-organizacion .sa-field label{font-weight:600;font-size:15px;margin:0}
.sa-organizacion .sa-field input,.sa-organizacion .sa-field select{width:100%;max-width:100%;margin:0}
.sa-organizacion .so-report-filters{display:grid;grid-template-columns:minmax(0,2fr) minmax(160px,1fr) auto;gap:16px;align-items:end}
.sa-organizacion .so-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:0}
.sa-organizacion .so-tabs{display:flex;gap:8px;flex-wrap:wrap;border-bottom:1px solid var(--line);padding-bottom:16px;margin-bottom:20px}
.sa-organizacion .so-tab{display:flex;align-items:center;justify-content:center;flex:1 1 170px;min-height:46px;border:1px solid var(--line);border-radius:8px;padding:10px 14px;font-weight:600;color:#304B7A;background:#E3E7ED;text-decoration:none;text-align:center}
.sa-organizacion .so-tab[aria-current=page]{background:#405D91;border-color:#405D91;color:#fff}
.sa-organizacion .so-tab:hover{filter:brightness(.96)}
.sa-organizacion .so-check{display:flex;align-items:center;gap:9px;width:fit-content;min-height:44px;margin-top:12px;font-weight:500}
.sa-organizacion .so-check input{width:19px;height:19px;margin:0;accent-color:#405D91}
.sa-organizacion .so-table-wrap{overflow-x:auto;max-width:100%;border:1px solid var(--line);border-radius:9px}
.sa-organizacion .so-results{min-width:calc(680px * var(--sa-scale,1));table-layout:auto}
.sa-organizacion .so-results.so-results-finanzas{min-width:calc(790px * var(--sa-scale,1))}
.sa-organizacion .so-results td{vertical-align:middle}
.sa-organizacion .so-results .so-action-cell{width:9em;min-width:9em;white-space:nowrap;overflow-wrap:normal;word-break:normal}
.sa-organizacion .so-results .so-action-cell .btn{white-space:nowrap;overflow-wrap:normal;word-break:normal;min-width:7.5em;max-width:none}
.sa-organizacion .so-results .sa-status{white-space:nowrap}
.sa-organizacion .so-report-filters .so-actions .btn{white-space:nowrap;flex-shrink:0}
.sa-organizacion .so-money{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}
.sa-organizacion .so-week{table-layout:fixed;min-width:780px;border-collapse:collapse;width:100%;margin:0}
body main .sa-organizacion table.so-week th,body main .sa-organizacion table.so-week td{border:1px solid #C8D0DA;text-align:center;padding:7px;vertical-align:middle}
body main .sa-organizacion table.so-week thead th{background:#D5DDE8;padding:12px 6px;color:#253044}
body main .sa-organizacion table.so-week th:first-child{width:92px}
body main .sa-organizacion table.so-week tbody th{background:#E3E7ED;font-size:14px;font-variant-numeric:tabular-nums;line-height:1.45}
body main .sa-organizacion table.so-week tbody td{height:68px;background:#E9EDF2}
.sa-organizacion .so-class{padding:10px 7px;margin:3px 0;border-radius:7px;border-left:3px solid #647FA7;background:#D8E4F5;color:#24324A;text-align:left;overflow-wrap:anywhere}
.sa-organizacion .so-class strong,.sa-organizacion .so-class span,.sa-organizacion .so-class small{display:block;line-height:1.35}
.sa-organizacion .so-class strong{font-size:15px}.sa-organizacion .so-class span,.sa-organizacion .so-class small{font-size:13px;margin-top:3px}
.sa-organizacion .so-tone-1{background:#E0E9E0;border-left-color:#66876B}.sa-organizacion .so-tone-2{background:#EAE1D2;border-left-color:#A28254}.sa-organizacion .so-tone-3{background:#E5E0F0;border-left-color:#8C79A8}.sa-organizacion .so-tone-4{background:#D9E7EB;border-left-color:#648996}
.sa-organizacion .so-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;margin-bottom:18px}.sa-organizacion .so-wide{grid-column:1/-1}
.sa-organizacion .so-empty{padding:20px;color:var(--muted);text-align:center}
.sa-organizacion .so-summary{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:12px;margin-top:18px}.sa-organizacion .so-summary>div{padding:12px;background:#E3E7ED;border-radius:8px}.sa-organizacion .so-summary small,.sa-organizacion .so-summary strong{display:block}
.sa-organizacion .so-report-content h1{font-size:25px;margin:0 0 10px}.sa-organizacion .so-report-content h2{margin:24px 0 10px}.sa-organizacion .so-report-content p{margin:8px 0 14px}.sa-organizacion .so-report-content table{margin:10px 0 22px;min-width:540px}.sa-organizacion .so-report-content{overflow-x:auto}
@media(max-width:1050px){.sa-organizacion .so-report-filters{grid-template-columns:minmax(0,1fr) minmax(0,1fr)}.sa-organizacion .so-report-filters .so-actions{grid-column:1/-1}}
@media(max-width:680px){.sa-organizacion .so-report-filters,.sa-organizacion .so-selector,.sa-organizacion .so-form-grid{grid-template-columns:minmax(0,1fr)}.sa-organizacion .so-actions .btn{flex:1}.sa-organizacion .so-heading .btn{width:100%}}
@media print{.sa-organizacion .so-week{min-width:0;table-layout:fixed}.sa-organizacion .so-week th:first-child{width:65px}.sa-organizacion .so-week td{height:auto!important}.sa-organizacion .so-class{padding:4px;break-inside:avoid;border:1px solid #aaa}.sa-organizacion .so-class strong,.sa-organizacion .so-class span,.sa-organizacion .so-class small{font-size:10px}.sa-organizacion .so-table-wrap{overflow:visible}.sa-organizacion .card{padding:0;box-shadow:none;border:none}}
</style>
