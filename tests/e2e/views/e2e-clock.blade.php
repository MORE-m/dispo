{{-- CI-2027: Browserzeit isolierter E2E-Server, nur mit $e2eClockOffsetMs eingebunden. --}}
<script>
    (function (offset) {
        const NativeDate = Date;
        function TestDate(...args) {
            if (!new.target) {
                return new NativeDate(NativeDate.now() + offset).toString();
            }
            return args.length === 0
                ? new NativeDate(NativeDate.now() + offset)
                : new NativeDate(...args);
        }
        TestDate.prototype = NativeDate.prototype;
        TestDate.now = () => NativeDate.now() + offset;
        TestDate.parse = NativeDate.parse;
        TestDate.UTC = NativeDate.UTC;
        window.Date = TestDate;
    })({{ (int) $e2eClockOffsetMs }});
</script>
