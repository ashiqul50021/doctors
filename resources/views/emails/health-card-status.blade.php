<x-mail::message>
# প্রিয় {{ $name }},

@if($event === 'approved')
আপনার **{{ config('app.name') }} Health Card** অনুমোদিত হয়েছে।

**Card নম্বর:** {{ $card->card_number }}<br>
**মেয়াদ:** {{ optional($card->expires_at)->format('d/m/Y') }} পর্যন্ত

আপনার অ্যাকাউন্টে লগইন করে Health Card পেজ থেকে কার্ডটি দেখতে ও প্রিন্ট করতে পারবেন। কার্ডের QR বা বারকোড স্ক্যান করলে ডাক্তার আপনার স্বাস্থ্য তথ্য দেখতে পারবেন এবং পার্টনার হাসপাতালে ডিসকাউন্ট পাবেন।

<x-mail::button :url="$cardUrl" color="primary">
Health Card দেখুন
</x-mail::button>
@elseif($event === 'rejected')
দুঃখিত, আপনার Health Card এর অনুরোধটি এখন গ্রহণ করা হয়নি।

@if($card->rejected_reason)
**কারণ:** {{ $card->rejected_reason }}
@endif

তথ্য ঠিক করে আপনি আবার অনুরোধ করতে পারবেন।

<x-mail::button :url="$cardUrl" color="primary">
Health Card পেজে যান
</x-mail::button>
@else
আপনার Health Card ({{ $card->card_number }}) বাতিল করা হয়েছে। কার্ডের QR/বারকোড আর কাজ করবে না।

কোনো প্রশ্ন থাকলে আমাদের সাপোর্টে যোগাযোগ করুন।
@endif

ধন্যবাদ,<br>
{{ config('app.name') }}
</x-mail::message>
