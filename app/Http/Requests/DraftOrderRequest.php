<?php

namespace App\Http\Requests;

use App\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;

class DraftOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customerId' => ['required', 'string'],
            'lineItems' => ['required', 'array'],
            'lineItems.*.variantId' => ['required'],
            'lineItems.*.name' => ['required', 'string'],
            'lineItems.*.product_name' => ['nullable', 'string'],
            'lineItems.*.qty' => ['required', 'numeric'],
        ];
    }

    public function messages(): array
    {
        return [
            'customerId.required' => 'Customer ID is required.',
            'lineItems.required' => 'At least one line item is required.',
            'lineItems.array' => 'Line items must be an array.',
            'lineItems.*.variantId.required' => 'Each line item must have a variant ID.',
            'lineItems.*.name.required' => 'Each line item must have a name.',
            'lineItems.*.qty.required' => 'Each line item must have a quantity.',
            'lineItems.*.qty.numeric' => 'Quantity must be a number.',
        ];
    }

    public function getCustomerGid(): string
    {
        return 'gid://shopify/Customer/'.$this->customerId;
    }

    public function getCustomer(): ?Customer
    {
        $customerGid = $this->getCustomerGid();

        return Customer::where('shopify_id', $customerGid)->first();
    }

    public function validCustomer(): bool
    {
        $customer = $this->getCustomer();

        return $customer !== null && $customer->level;
    }
}
