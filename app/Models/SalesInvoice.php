<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SalesInvoice extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'sales_invoices';

    const STATUS_DRAFT = 'DRAFT';
    const STATUS_POSTED = 'POSTED';
    const STATUS_CANCELLED = 'CANCELLED';

    const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_POSTED,
        self::STATUS_CANCELLED,
    ];

    protected $fillable = [
        'invoice_number',
        'sales_order_id',
        'party_id',
        'party_state_code',
        'gstin',
        'gst_type',
        'vehicle_no',
        'transport_mode',
        'eway_bill_no',
        'invoice_date',
        'taxable_amount',
        'tax_amount',
        'round_off',
        'net_amount',
        'status',
        'remarks',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'sales_order_id' => 'integer',
        'party_id' => 'integer',
        'invoice_date' => 'date',
        'taxable_amount' => 'decimal:4',
        'tax_amount' => 'decimal:4',
        'round_off' => 'decimal:4',
        'net_amount' => 'decimal:4',
    ];

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(PartyMaster::class, 'party_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SalesInvoiceItem::class);
    }

    // Indian-numbering (lakh/crore) amount-in-words for the printed invoice footer.
    public function amountInWords(): string
    {
        $rupees = (int) floor((float) $this->net_amount);
        $paise = (int) round(((float) $this->net_amount - $rupees) * 100);

        $words = 'Rupees ' . ($rupees > 0 ? $this->numberToIndianWords($rupees) : 'Zero');

        if ($paise > 0) {
            $words .= ' and ' . $this->numberToIndianWords($paise) . ' Paise';
        }

        return $words . ' Only';
    }

    protected function numberToIndianWords(int $number): string
    {
        $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten',
            'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
        $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

        $twoDigits = function (int $n) use ($ones, $tens): string {
            if ($n < 20) {
                return $ones[$n];
            }

            return trim($tens[intdiv($n, 10)] . ' ' . $ones[$n % 10]);
        };

        $threeDigits = function (int $n) use ($twoDigits, $ones): string {
            if ($n < 100) {
                return $twoDigits($n);
            }

            return trim($ones[intdiv($n, 100)] . ' Hundred ' . $twoDigits($n % 100));
        };

        if ($number === 0) {
            return 'Zero';
        }

        $crore = intdiv($number, 10000000);
        $number %= 10000000;
        $lakh = intdiv($number, 100000);
        $number %= 100000;
        $thousand = intdiv($number, 1000);
        $number %= 1000;
        $hundred = $number;

        $parts = [];
        if ($crore > 0) {
            $parts[] = $threeDigits($crore) . ' Crore';
        }
        if ($lakh > 0) {
            $parts[] = $threeDigits($lakh) . ' Lakh';
        }
        if ($thousand > 0) {
            $parts[] = $threeDigits($thousand) . ' Thousand';
        }
        if ($hundred > 0) {
            $parts[] = $threeDigits($hundred);
        }

        return trim(implode(' ', $parts));
    }
}
