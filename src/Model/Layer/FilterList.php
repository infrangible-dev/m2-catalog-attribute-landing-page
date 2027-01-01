<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAttributeLandingPage\Model\Layer;

use Infrangible\CatalogAttributeLandingPage\Model\Layer\Category\FilterableAttributeList;
use Infrangible\CatalogAttributeLandingPage\Model\Layer\Filter\Attribute;
use Infrangible\CatalogAttributeLandingPage\Model\Layer\Filter\AttributeSet;
use Infrangible\Core\Helper\Registry;
use Magento\CatalogSearch\Model\Layer\Filter\Category;
use Magento\CatalogSearch\Model\Layer\Filter\Decimal;
use Magento\CatalogSearch\Model\Layer\Filter\Price;
use Magento\Catalog\Model\Config\LayerCategoryConfig;
use Magento\Catalog\Model\Layer;
use Magento\Catalog\Model\Layer\Filter\AbstractFilter;
use Magento\Eav\Model\Entity\Attribute\AbstractAttribute;
use Magento\Framework\ObjectManagerInterface;

/**
 * Filters of the layer of the landing pages: the filters of the search, with the attribute filter of the landing
 * pages and the filter of the attribute set.
 */
class FilterList extends Layer\FilterList
{
    /**
     * @param ObjectManagerInterface $objectManager
     * @param FilterableAttributeList $filterableAttributes
     * @param LayerCategoryConfig $layerCategoryConfig
     * @param Registry $registryHelper
     */
    public function __construct(
        ObjectManagerInterface $objectManager,
        FilterableAttributeList $filterableAttributes,
        LayerCategoryConfig $layerCategoryConfig,
        protected Registry $registryHelper
    ) {
        parent::__construct(
            $objectManager,
            $filterableAttributes,
            $layerCategoryConfig,
            [
                self::ATTRIBUTE_FILTER => Attribute::class,
                self::PRICE_FILTER     => Price::class,
                self::DECIMAL_FILTER   => Decimal::class,
                self::CATEGORY_FILTER  => Category::class,
                'attribute_set'        => AttributeSet::class
            ]
        );
    }

    /**
     * Returns the filters of the layer, with the filter of the attribute set.
     *
     * @param Layer $layer
     *
     * @return AbstractFilter[]
     */
    public function getFilters(Layer $layer): array
    {
        if (count($this->filters) === 0) {
            parent::getFilters($layer);

            $attributeSetFilter = $this->objectManager->create(
                $this->filterTypes[ 'attribute_set' ],
                ['layer' => $layer]
            );

            if ($attributeSetFilter instanceof AbstractFilter) {
                $this->filters[] = $attributeSetFilter;
            }

            $this->markFixedFilters();
        }

        return $this->filters;
    }

    /**
     * Marks the filters of the attributes of the page, whose values visitors can't change.
     *
     * Modules that let visitors select several values of a filter leave filters with this mark alone.
     *
     * @return void
     */
    private function markFixedFilters(): void
    {
        $pageAttributeCodes = $this->registryHelper->registry('attribute_filter');

        if (! is_array($pageAttributeCodes)) {
            return;
        }

        foreach ($this->filters as $filter) {
            $attribute = $filter->getData('attribute_model');

            if ($attribute instanceof AbstractAttribute &&
                in_array($attribute->getAttributeCode(), $pageAttributeCodes, true)) {

                $filter->setData('infrangible_fixed', true);
            }
        }
    }
}
