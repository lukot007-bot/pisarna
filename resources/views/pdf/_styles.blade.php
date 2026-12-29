{{-- Slog »Klasika« za vse dokumente: pisava Exo 2, barve Pisarne (gozdno zelena, tople sive). --}}
<style>
    @font-face { font-family: 'Exo2'; font-weight: normal; font-style: normal; src: url('{{ resource_path('fonts/exo2/Exo2-Regular.ttf') }}') format('truetype'); }
    @font-face { font-family: 'Exo2'; font-weight: 600; font-style: normal; src: url('{{ resource_path('fonts/exo2/Exo2-SemiBold.ttf') }}') format('truetype'); }
    @font-face { font-family: 'Exo2'; font-weight: bold; font-style: normal; src: url('{{ resource_path('fonts/exo2/Exo2-ExtraBold.ttf') }}') format('truetype'); }
    @page { margin: 16mm 17mm 22mm; }
    body { font-family: 'Exo2', 'DejaVu Sans', sans-serif; color: #23251F; font-size: 8.8pt; line-height: 1.3; }
    table { border-collapse: collapse; }
    .b { font-weight: bold; } .sb { font-weight: 600; } .i { font-style: italic; }
    .muted { color: #64665D; } .acc { color: #3F5E45; } .small { font-size: 7.6pt; }
    .r { text-align: right; } .c { text-align: center; }
    .num { text-align: right; white-space: nowrap; }
    .caps { text-transform: uppercase; letter-spacing: 1.2pt; font-size: 6.8pt; font-weight: 600; color: #64665D; }
    .rule { height: 2pt; background: #3F5E45; margin: 5mm 0 6mm; }
    .lines { width: 100%; }
    .lines th { border-bottom: 1.2pt solid #23251F; padding: 4pt 4pt; font-size: 7pt; text-transform: uppercase; letter-spacing: .8pt; text-align: left; }
    .lines td { border-bottom: .6pt solid #E1DFD7; padding: 6pt 4pt; vertical-align: top; }
    .totals { width: 45%; margin-left: 55%; margin-top: 4mm; }
    .totals td { padding: 2pt 4pt; }
    .totals tr.final td { padding: 5pt 4pt; border-top: 1.2pt solid #23251F; font-size: 11pt; font-weight: bold; }
    .meta td { padding: 1pt 0; }
    .footer { position: fixed; bottom: -13mm; left: 0; right: 0; text-align: center; font-size: 6.8pt; color: #64665D; border-top: 0.3pt solid #D9D7CC; padding-top: 2mm; }
    .watermark { position: fixed; top: 95mm; left: 0; right: 0; text-align: center; font-size: 72pt; font-weight: bold; color: #E9E7DF; transform: rotate(-30deg); }
</style>
