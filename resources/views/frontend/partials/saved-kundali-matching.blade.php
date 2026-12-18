@php
    $savedMatches = $savedMatches ?? [];
    $matchSession = new \Symfony\Component\HttpFoundation\Session\Session();
    $matchToken = !empty($isAstrologerPortal)
        ? $matchSession->get('astrotoken')
        : $matchSession->get('token');
    $reportRouteName = !empty($isAstrologerPortal)
        ? 'front.astrologers.kundaliMatchReport'
        : 'front.kundaliMatchReport';
@endphp

@if(!empty($matchToken))
<div class="col-12 mt-4">
    <div class="shadow-pink p-3 rounded">
        <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
            <h3 class="font-16 font-weight-bold mb-0">Saved Kundali Matching Reports</h3>
            <span class="font-12 text-muted">{{ count($savedMatches) }} saved</span>
        </div>

        @if(count($savedMatches) > 0)
            <div style="max-height: 360px; overflow-y: auto; overflow-x: hidden;">
                <ul class="list-unstyled mb-0">
                    @foreach($savedMatches as $pair)
                        @php
                            $boy = $pair['male'];
                            $girl = $pair['female'];
                        @endphp
                        <li class="border-bottom py-2 px-2 saved-match-row">
                            <div class="row align-items-center">
                                <div class="col-10">
                                    <a href="{{ route($reportRouteName, ['male_kundli_id' => $boy->id, 'female_kundli_id' => $girl->id]) }}"
                                       class="text-decoration-none d-block colorblack">
                                        <p class="mb-1 font-14 font-weight-bold">
                                            {{ $boy->name }} <span style="color:#ee4e5e;">&amp;</span> {{ $girl->name }}
                                        </p>
                                        <p class="mb-0 font-12">
                                            Boy: {{ date('d-m-Y', strtotime($boy->birthDate)) }} ({{ $boy->birthPlace }})
                                        </p>
                                        <p class="mb-0 font-12">
                                            Girl: {{ date('d-m-Y', strtotime($girl->birthDate)) }} ({{ $girl->birthPlace }})
                                        </p>
                                    </a>
                                </div>
                                <div class="col-2 text-center">
                                    <form class="deleteMatchForm mb-0">
                                        <input type="hidden" name="id" value="{{ $boy->id }}">
                                        <input type="hidden" name="female_id" value="{{ $girl->id }}">
                                        <a href="javascript:void(0)"
                                           class="deleteKundaliMatch"
                                           title="Delete Kundali Match"
                                           style="color:#ff5c5c;cursor:pointer;font-size:16px;">
                                            <i class="fa-solid fa-trash"></i>
                                        </a>
                                    </form>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        @else
            <p class="text-center font-14 text-muted mb-0 py-3">No saved Kundali Matching reports yet.</p>
        @endif
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    if (typeof window.jQuery === 'undefined') return;
    jQuery(document).on('click', '.deleteKundaliMatch', function(e) {
        e.preventDefault();
        var $form = jQuery(this).closest('.deleteMatchForm');
        var $row = jQuery(this).closest('.saved-match-row');

        Swal.fire({
            title: 'Are you sure you want to delete?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                jQuery.ajax({
                    url: '{{ route("api.deleteKundali", ["token" => $matchToken]) }}',
                    type: 'POST',
                    data: $form.serialize(),
                    success: function() {
                        toastr.success('Kundali Match Deleted Successfully');
                        $row.fadeOut(200, function() {
                            window.location.reload();
                        });
                    },
                    error: function(xhr) {
                        var errMsg = (xhr.responseJSON && (xhr.responseJSON.message || xhr.responseJSON.error)) || 'Failed to delete Kundali Match';
                        toastr.error(errMsg);
                    }
                });
            }
        });
    });
});
</script>
@endif
