@extends('log-viewer::bootstrap-3._master')

@section('title', 'LogViewer - '.__('Logs'))

<?php /** @var  Illuminate\Pagination\LengthAwarePaginator  $rows */ ?>

@section('content')
    <h1 class="page-header">@lang('Logs')</h1>

    {{ $rows->links('log-viewer::bootstrap-3._pagination') }}

    <div class="table-responsive">
        <table class="table table-condensed table-hover table-stats">
            <thead>
                <tr>
                    @foreach($headers as $key => $header)
                    <th class="{{ $key == 'date' ? 'text-left' : 'text-center' }}">
                        @if ($key == 'date')
                            <span class="label label-info">{{ $header }}</span>
                        @else
                            <span class="level level-{{ $key }}">
                                {{ log_styler()->icon($key) }} {{ $header }}
                            </span>
                        @endif
                    </th>
                    @endforeach
                    <th class="text-right">@lang('Actions')</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $date => $row)
                    <tr>
                        @foreach($row as $key => $value)
                            <td class="{{ $key == 'date' ? 'text-left' : 'text-center' }}">
                                @if ($key == 'date')
                                    <span class="label label-primary">{{ $value }}</span>
                                @elseif ($value == 0)
                                    <span class="level level-empty">{{ $value }}</span>
                                @else
                                    <a href="{{ route('log-viewer::logs.filter', [$date, $key]) }}">
                                        <span class="level level-{{ $key }}">{{ $value }}</span>
                                    </a>
                                @endif
                            </td>
                        @endforeach
                        <td class="text-right">
                            <a href="{{ route('log-viewer::logs.show', [$date]) }}" class="btn btn-xs btn-info" title="@lang('View log')" aria-label="@lang('View log')">
                                <i class="fa fa-search"></i>
                            </a>
                            @if (in_array($date, $dailyDates))
                                <a href="{{ route('log-viewer::logs.download', [$date]) }}" class="btn btn-xs btn-success" title="@lang('Download')" aria-label="@lang('Download')">
                                    <i class="fa fa-download"></i>
                                </a>
                                <a href="#delete-log-modal" class="btn btn-xs btn-danger" data-log-date="{{ $date }}" title="@lang('Delete')" aria-label="@lang('Delete')">
                                    <i class="fa fa-trash-o"></i>
                                </a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="text-center">
                            <span class="label label-default">@lang('The list of logs is empty!')</span>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $rows->links('log-viewer::bootstrap-3._pagination') }}
@endsection

@section('modals')
    {{-- DELETE MODAL --}}
    <div id="delete-log-modal" class="modal fade" role="dialog" aria-labelledby="delete-log-modal-label">
        <div class="modal-dialog">
            <form id="delete-log-form" action="{{ route('log-viewer::logs.delete') }}" method="POST">
                <input type="hidden" name="_method" value="DELETE">
                <input type="hidden" name="_token" value="{{ csrf_token() }}">
                <input type="hidden" name="date" value="">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                        <h4 class="modal-title" id="delete-log-modal-label">@lang('Delete log file')</h4>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-danger delete-log-error" role="alert" style="display: none;"></div>
                        <p></p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-sm btn-default pull-left" data-dismiss="modal">@lang('Cancel')</button>
                        <button type="submit" class="btn btn-sm btn-danger" data-loading-text="@lang('Loading')&hellip;">@lang('Delete')</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(function () {
            var deleteLogModal = $('div#delete-log-modal'),
                deleteLogForm  = $('form#delete-log-form'),
                submitBtn      = deleteLogForm.find('button[type=submit]'),
                submitBtnText  = submitBtn.text(),
                errorBox       = deleteLogModal.find('.delete-log-error'),
                errorMessage   = @json(__('Unable to delete the log file.'));

            function resetSubmitBtn() {
                submitBtn.prop('disabled', false).text(submitBtnText);
            }

            function clearError() {
                errorBox.text('').hide();
            }

            function showError() {
                errorBox.text(errorMessage).show();
            }

            $("a[href='#delete-log-modal']").on('click', function(event) {
                event.preventDefault();
                var date    = $(this).data('log-date'),
                    message = @json(__('Are you sure you want to delete this log file: :date ?'));

                deleteLogForm.find('input[name=date]').val(date);
                deleteLogModal.find('.modal-body p').text(message.replace(':date', date));

                clearError();
                deleteLogModal.modal('show');
            });

            deleteLogModal.on('show.bs.modal', clearError);

            deleteLogForm.on('submit', function(event) {
                event.preventDefault();
                clearError();
                submitBtn.prop('disabled', true).text(submitBtn.data('loading-text') || submitBtnText);

                $.ajax({
                    url:      $(this).attr('action'),
                    type:     $(this).attr('method'),
                    dataType: 'json',
                    data:     $(this).serialize(),
                    success: function(data) {
                        if (data.result === 'success') {
                            deleteLogModal.modal('hide');
                            location.reload();
                        }
                        else {
                            resetSubmitBtn();
                            showError();
                            console.error(data);
                        }
                    },
                    error: function(xhr, textStatus, errorThrown) {
                        resetSubmitBtn();
                        showError();
                        console.error(xhr.responseJSON || errorThrown);
                    }
                });

                return false;
            });

            deleteLogModal.on('hidden.bs.modal', function() {
                deleteLogForm.find('input[name=date]').val('');
                deleteLogModal.find('.modal-body p').text('');
                resetSubmitBtn();
                clearError();
            });
        });
    </script>
@endsection
