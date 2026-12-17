<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClaimRequest;
use App\Http\Requests\StoreInsurancePolicyRequest;
use App\Http\Requests\UpdateInsurancePolicyRequest;
use App\Http\Resources\ClaimResource;
use App\Http\Resources\InsurancePolicyResource;
use App\Models\InsurancePolicy;
use App\Services\PolicyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class InsurancePolicyController extends Controller
{
    public function __construct(
        private readonly PolicyService $policyService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', InsurancePolicy::class);

        $policies = $this->policyService->listBrokerPolicies($request->user());

        return InsurancePolicyResource::collection($policies);
    }

    public function store(StoreInsurancePolicyRequest $request): JsonResponse
    {
        Gate::authorize('create', InsurancePolicy::class);

        $policy = $this->policyService->createPolicyWithInitialClaim(
            $request->user(),
            $request->validated(),
        );

        return (new InsurancePolicyResource($policy))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(InsurancePolicy $policy): InsurancePolicyResource
    {
        Gate::authorize('view', $policy);

        return new InsurancePolicyResource($this->policyService->getPolicyWithClaims($policy));
    }

    public function update(UpdateInsurancePolicyRequest $request, InsurancePolicy $policy): InsurancePolicyResource
    {
        Gate::authorize('update', $policy);

        $updatedPolicy = $this->policyService->updatePolicy($policy, $request->validated());

        return new InsurancePolicyResource($updatedPolicy);
    }

    public function destroy(InsurancePolicy $policy): Response
    {
        Gate::authorize('delete', $policy);

        $this->policyService->deletePolicy($policy);

        return response()->noContent();
    }

    public function storeClaim(StoreClaimRequest $request, InsurancePolicy $policy): JsonResponse
    {
        Gate::authorize('addClaim', $policy);

        $claim = $this->policyService->registerClaim($policy, $request->validated());

        return (new ClaimResource($claim))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }
}
