<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class TraceabilityChatbotService
{
    private const QUESTION_STOP_WORDS = [
        'ban', 'biet', 'cho', 'cua', 'gi', 'giup', 'hay', 'la', 'minh', 'nao',
        'nhe', 'o', 'san', 'toi', 'voi', 've', 'co', 'khong', 'the', 'nay',
        'do', 'duoc', 'mot', 'nhung', 'cac', 'lo', 'hang',
    ];

    public function reply(string $question): string
    {
        $question = $this->normalize($question);
        $product = $this->findProduct($question);

        if ($product === null) {
            return 'Tôi chưa nhận diện được sản phẩm. Vui lòng nhập tên sản phẩm hoặc mã SKU, ví dụ: “Cà chua bi trồng ở đâu?” hoặc “NSX-001”.';
        }

        $batches = Batch::query()
            ->where('product_id', $product->id)
            ->with([
                'invoiceItem.invoice.supplier',
                'events' => fn ($events) => $events->where('is_public', true)->orderBy('event_at')->orderBy('id'),
            ])
            ->latest()
            ->limit(5)
            ->get();

        if ($batches->isEmpty()) {
            return "Sản phẩm {$product->name} ({$product->sku}) hiện chưa có lô hàng được liên kết nên chưa có dữ liệu truy xuất.";
        }

        if ($this->asksAboutOrigin($question)) {
            return $this->answerOrigin($product, $batches);
        }

        if ($this->asksAboutHarvest($question)) {
            return $this->answerBatchFact($product, $batches, 'harvested_at', 'ngày thu hoạch');
        }

        if ($this->asksAboutExpiry($question)) {
            return $this->answerBatchFact($product, $batches, 'expires_at', 'hạn sử dụng');
        }

        if ($this->asksAboutCertification($question)) {
            return $this->answerBatchFact($product, $batches, 'certification', 'chứng nhận');
        }

        if ($this->asksAboutJourney($question)) {
            return $this->answerJourney($product, $batches);
        }

        return $this->answerSummary($product, $batches);
    }

    private function findProduct(string $question): ?Product
    {
        $questionWords = array_values(array_diff(
            explode(' ', $question),
            self::QUESTION_STOP_WORDS,
        ));
        $matches = Product::query()
            ->where('is_active', true)
            ->get(['id', 'sku', 'name'])
            ->map(function (Product $product) use ($question, $questionWords): array {
                $name = $this->normalize($product->name);
                $sku = $this->normalize($product->sku);

                if ($sku !== '' && str_contains($question, $sku)) {
                    return ['product' => $product, 'score' => 10000 + strlen($sku)];
                }

                if ($name !== '' && str_contains($question, $name)) {
                    return ['product' => $product, 'score' => 1000 + strlen($name)];
                }

                $nameWords = array_values(array_diff(explode(' ', $name), self::QUESTION_STOP_WORDS));
                $matchedWords = count(array_intersect($nameWords, $questionWords));

                return [
                    'product' => $product,
                    'score' => $matchedWords > 0 && $nameWords !== []
                        ? ($matchedWords * 100) + (int) round($matchedWords / count($nameWords) * 99)
                        : 0,
                ];
            })
            ->filter(fn (array $match): bool => $match['score'] > 0)
            ->sortByDesc('score')
            ->values();

        if ($matches->isEmpty()) {
            return null;
        }

        $topScore = $matches->first()['score'];
        $topMatches = $matches->takeWhile(fn (array $match): bool => $match['score'] === $topScore);

        if ($topMatches->count() > 1) {
            return null;
        }

        return $matches->first()['product'];
    }

    private function answerOrigin(Product $product, Collection $batches): string
    {
        $details = $batches->map(function (Batch $batch): string {
            $supplier = $this->supplierDescription($batch);
            $origin = $batch->origin ?: 'chưa được cập nhật';

            return "Lô {$batch->code}: vùng trồng {$origin}; {$supplier}.";
        });

        return $this->appendDemoNotice(
            "Thông tin nguồn gốc của {$product->name}:\n".$details->implode("\n"),
            $batches,
        );
    }

    private function answerBatchFact(Product $product, Collection $batches, string $field, string $label): string
    {
        $details = $batches->map(function (Batch $batch) use ($field, $label): string {
            $value = $batch->{$field};
            $formatted = $value instanceof \DateTimeInterface
                ? $value->format('d/m/Y')
                : ($value ?: 'chưa được cập nhật');

            return "Lô {$batch->code}: {$label} {$formatted}.";
        });

        return $this->appendDemoNotice(
            "Thông tin {$label} của {$product->name}:\n".$details->implode("\n"),
            $batches,
        );
    }

    private function answerJourney(Product $product, Collection $batches): string
    {
        $details = $batches->map(function (Batch $batch): string {
            if ($batch->events->isEmpty()) {
                return "Lô {$batch->code}: chưa có nhật ký hành trình công khai.";
            }

            $events = $batch->events->take(5)->map(fn ($event): string => sprintf(
                '- %s · %s · %s · %s',
                $event->stageLabel(),
                $event->event_at->format('d/m/Y H:i'),
                $event->location ?: 'Địa điểm chưa được cập nhật',
                $event->details,
            ));

            return "Lô {$batch->code}:\n".$events->implode("\n");
        });

        return $this->appendDemoNotice(
            "Các mốc hành trình công khai của {$product->name}:\n".$details->implode("\n"),
            $batches,
        );
    }

    private function answerSummary(Product $product, Collection $batches): string
    {
        $details = $batches->map(function (Batch $batch): string {
            $supplier = $this->supplierDescription($batch);
            $harvestedAt = $batch->harvested_at?->format('d/m/Y') ?? 'chưa cập nhật';
            $expiresAt = $batch->expires_at?->format('d/m/Y') ?? 'chưa cập nhật';
            $certification = $batch->certification ?: 'chưa cung cấp hồ sơ';

            return "Lô {$batch->code}: vùng trồng {$batch->origin}; {$supplier}; thu hoạch {$harvestedAt}; hạn sử dụng {$expiresAt}; chứng nhận {$certification}.";
        });

        return $this->appendDemoNotice(
            "Thông tin truy xuất công khai của {$product->name} ({$product->sku}):\n".$details->implode("\n")."\n\nThông tin này được ghi nhận trong hệ thống, không thay thế kiểm định độc lập.",
            $batches,
        );
    }

    private function appendDemoNotice(string $answer, Collection $batches): string
    {
        if ($batches->contains(fn (Batch $batch): bool => str_starts_with($batch->code, 'DEMO-')
            || $batch->invoiceItem?->invoice?->supplier?->record_type === Supplier::TYPE_DEMO)) {
            return $answer."\n\nLưu ý: lô hiển thị là dữ liệu mô phỏng, chưa xác minh và không đại diện cho nguồn gốc thực tế.";
        }

        return $answer;
    }

    private function supplierDescription(Batch $batch): string
    {
        $supplier = $batch->invoiceItem?->invoice?->supplier;

        if (! $supplier) {
            return 'nhà cung cấp chưa được cập nhật';
        }

        if ($supplier->record_type === Supplier::TYPE_PUBLIC_REFERENCE) {
            return "hồ sơ nhà cung cấp tham khảo {$supplier->name} (không xác nhận giao dịch)";
        }

        return "nhà cung cấp {$supplier->name}";
    }

    private function asksAboutOrigin(string $question): bool
    {
        return $this->containsAny($question, ['nguon goc', 'xuat xu', 'vung trong', 'o dau', 'trong o dau']);
    }

    private function asksAboutHarvest(string $question): bool
    {
        return $this->containsAny($question, ['thu hoach', 'ngay hai']);
    }

    private function asksAboutExpiry(string $question): bool
    {
        return $this->containsAny($question, ['han su dung', 'han dung', 'het han']);
    }

    private function asksAboutCertification(string $question): bool
    {
        return $this->containsAny($question, ['chung nhan', 'vietgap', 'globalgap', 'huu co']);
    }

    private function asksAboutJourney(string $question): bool
    {
        return $this->containsAny($question, ['hanh trinh', 'nhat ky', 'cac moc', 'su kien']);
    }

    private function containsAny(string $value, array $phrases): bool
    {
        foreach ($phrases as $phrase) {
            if (str_contains($value, $phrase)) {
                return true;
            }
        }

        return false;
    }

    private function normalize(string $value): string
    {
        return trim(preg_replace('/\s+/', ' ', Str::lower(Str::ascii($value))) ?? '');
    }
}
