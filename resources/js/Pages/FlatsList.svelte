<script>
    import { ArrowLeft, Pencil, Plus } from '@lucide/svelte';
    import Layout from './Shared/Layout.svelte';

    let { bina, flats } = $props();
</script>

<svelte:head>
    <title>Bina Daireleri - {bina.name}</title>
</svelte:head>

<Layout>
    <main class="section container">
        <header class="my-6">
            <h1 class="title has-text-weight-light is-size-1">Bina Daireleri</h1>
            <h2 class="subtitle has-text-weight-light">Binaların dairesi, alan ve oda sayısı</h2>
        </header>

        <a href={`/bina-view/${bina.id}`} class="icon-text">
            <span class="icon"><ArrowLeft size={18} /></span><span>Geri</span>
        </a>

        <nav class="level my-6">
            <div class="level-left">
                <a href={`/flats-form/${bina.id}`} class="button is-link">
                    <span class="icon is-small"><Plus size={18} /></span>
                    <span>Bina Daireleri Ekle</span>
                </a>
            </div>
        </nav>

        {#if flats.total > 0}
            <div class="table-container">
                <table class="table is-fullwidth">
                    <caption>Toplam <b>{flats.total}</b> daire vardır</caption>
                    <thead>
                        <tr>
                            <th>Kapı No</th>
                            <th>Alan</th>
                            <th>Oda Sayısı</th>
                            <th class="has-text-right">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        {#each flats.data as flat}
                            <tr>
                                <td>{flat.door_no}</td>
                                <td>{flat.area}</td>
                                <td>{flat.no_of_rooms}</td>
                                <td class="has-text-right">
                                    <a href={`/flats-form/${bina.id}/${flat.id}`} class="icon" aria-label="Düzenle">
                                        <Pencil size={18} />
                                    </a>
                                </td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </div>
            {#if flats.links?.length > 3}
                <nav class="pagination is-centered" aria-label="Sayfalar">
                    {#each flats.links as link}
                        {#if link.url}
                            <a class:is-current={link.active} class="pagination-link" href={link.url} aria-label={link.label}>{@html link.label}</a>
                        {/if}
                    {/each}
                </nav>
            {/if}
        {:else}
            <div class="notification is-warning is-light">Bina için tanımlanmış daire bulunmamaktadır.</div>
        {/if}
    </main>
</Layout>
