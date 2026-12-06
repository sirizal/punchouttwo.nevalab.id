<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Mengembalikan keranjang ke Coupa…</title>
        <style>
            body { font-family: ui-sans-serif, system-ui, sans-serif; background: #fafafa; color: #171717; display: grid; min-height: 100vh; place-items: center; margin: 0; }
            .card { background: #fff; border: 1px solid #e5e5e5; padding: 2.5rem 3rem; text-align: center; max-width: 26rem; }
            .badge { display: inline-block; background: #FFD500; color: #171717; font-weight: 800; padding: .25rem .6rem; text-transform: uppercase; font-size: .7rem; letter-spacing: .08em; }
            h1 { font-size: 1.1rem; margin: 1rem 0 .5rem; }
            p { color: #525252; font-size: .85rem; line-height: 1.6; margin: 0; }
            button { margin-top: 1.25rem; background: #FFD500; border: 0; color: #171717; font-weight: 700; padding: .7rem 1.4rem; cursor: pointer; }
        </style>
    </head>
    <body>
        <div class="card">
            <span class="badge">Kärcher</span>
            <h1>Mengembalikan keranjang ke Coupa…</h1>
            <p>Jangan tutup halaman ini. Anda akan diarahkan kembali ke Coupa untuk menyelesaikan requisition.</p>

            <form id="coupa-return" method="POST" action="{{ $browserFormPost }}">
                <input type="hidden" name="cXML-urlencoded" value="{{ $payload }}">
                <noscript>
                    <button type="submit">Kembali ke Coupa</button>
                </noscript>
            </form>
        </div>

        <script>document.getElementById('coupa-return').submit();</script>
    </body>
</html>
