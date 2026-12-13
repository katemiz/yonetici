<script>
    import { untrack } from 'svelte';
    import { ArrowLeft } from '@lucide/svelte';
    import Layout from './Shared/Layout.svelte';

    let { bina, flat = null, oldInput = {}, errors = {} } = $props();
    let doorNo = $state(untrack(() => oldInput.door_no ?? flat?.door_no ?? ''));
    let area = $state(untrack(() => oldInput.area ?? flat?.area ?? ''));
    let noOfRooms = $state(untrack(() => oldInput.no_of_rooms ?? flat?.no_of_rooms ?? ''));
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const pageTitle = $derived(flat ? 'Daire Tanımı Güncelle' : 'Daire Tanımı');

    function value(field, fallback = '') {
        return oldInput?.[field] ?? fallback ?? '';
    }

    function firstError(field) {
        const error = errors?.[field];
        return Array.isArray(error) ? error[0] : error;
    }
</script>

<svelte:head>
    <title>{pageTitle} - {bina.name}</title>
</svelte:head>

<Layout>
    <main class="section container">
        <h1 class="title mt-6 has-text-weight-light is-size-1 has-text-left">{pageTitle}</h1>
        <h2 class="subtitle">{bina.name} için daire tanımlaması</h2>

        <div class="mb-5">
            <a href={`/bina-view/${bina.id}`} class="icon-text">
                <span class="icon"><ArrowLeft size={18} /></span>
                <span>Geri</span>
            </a>
        </div>

        <form action={flat ? `/flats-update/${bina.id}/${flat.id}` : `/flats-add/${bina.id}`} method="POST">
            <input type="hidden" name="_token" value={csrfToken}>

            <div class="box">
                <div class="field">
                    <label class="label" for="flat-door-no">Kapı No</label>
                    <div class="control">
                        <input
                            class="input"
                            id="flat-door-no"
                            name="door_no"
                            type="text"
                            placeholder="1"
                            value={doorNo}
                        >
                    </div>
                    {#if firstError('door_no')}<p class="help has-text-danger">{firstError('door_no')}</p>{/if}
                </div>

                <div class="field">
                    <label class="label" for="flat-area">Alan</label>
                    <div class="control">
                        <input
                            class="input"
                            id="flat-area"
                            name="area"
                            type="number"
                            step="any"
                            placeholder="50"
                            value={area}
                        >
                    </div>
                    {#if firstError('area')}<p class="help has-text-danger">{firstError('area')}</p>{/if}
                </div>

                <div class="field">
                    <label class="label" for="flat-no-of-rooms">Oda Sayısı</label>
                    <div class="control">
                        <input
                            class="input"
                            id="flat-no-of-rooms"
                            name="no_of_rooms"
                            type="number"
                            placeholder="2"
                            value={noOfRooms}
                        >
                    </div>
                    {#if firstError('no_of_rooms')}<p class="help has-text-danger">{firstError('no_of_rooms')}</p>{/if}
                </div>

                <div class="buttons is-right">
                    <button class="button is-link" type="submit">{flat ? 'Güncelle' : 'Kaydet'}</button>
                </div>
            </div>
        </form>
    </main>
</Layout>
