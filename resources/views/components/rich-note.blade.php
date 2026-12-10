@props(['model' => 'note', 'value' => '', 'label' => 'Details'])

<div wire:ignore class="rich-editor" x-data="richNote" data-initial="{{ $value }}" x-on:rich-note="$wire.set('{{ $model }}', $event.detail.html)">
    <span class="rich-editor__label">{{ $label }}</span>
    <div class="rich-editor__toolbar" role="toolbar" aria-label="Formatting">
        <button type="button" x-on:mousedown.prevent="command('bold')" title="Bold"><b>B</b></button>
        <button type="button" x-on:mousedown.prevent="command('italic')" title="Italic"><i>I</i></button>
        <button type="button" x-on:mousedown.prevent="command('underline')" title="Underline"><u>U</u></button>
        <button type="button" x-on:mousedown.prevent="list(false)" title="Bulleted list">• List</button>
        <button type="button" x-on:mousedown.prevent="list(true)" title="Numbered list">1. List</button>
        <button type="button" x-on:mousedown.prevent="command('formatBlock', 'h3')" title="Heading">H</button>
        <button type="button" x-on:mousedown.prevent="table()" title="Table">Table</button>
        <button type="button" x-on:mousedown.prevent="link()" title="Link">Link</button>
        <button type="button" x-on:mousedown.prevent="clear()" title="Erase all details">Clear</button>
        <button type="button" x-show="inTable" x-cloak x-on:mousedown.prevent="addRow()" title="Add a row below">+ Row</button>
        <button type="button" x-show="inTable" x-cloak x-on:mousedown.prevent="deleteRow()" title="Delete this row">− Row</button>
        <button type="button" x-show="inTable" x-cloak x-on:mousedown.prevent="addColumn()" title="Add a column to the right">+ Col</button>
        <button type="button" x-show="inTable" x-cloak x-on:mousedown.prevent="deleteColumn()" title="Delete this column">− Col</button>
    </div>
    <div class="rich-editor__area" contenteditable="true" role="textbox" aria-multiline="true" aria-label="{{ $label }}" data-placeholder="Optional details. Bold, italic, lists, and tables." x-ref="editor" x-on:input="publish()" x-on:keyup="syncTable()" x-on:mouseup="syncTable()"></div>
</div>
