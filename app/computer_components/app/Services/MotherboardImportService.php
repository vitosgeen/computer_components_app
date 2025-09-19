<?php

namespace App\Services;

class MotherboardImportService
{
    private $_manufacturerService;

    private $_categoryService;

    private $_motherboardService;

    private $_motherboardOverviewService;

    private $_motherboardSupportService;

    private $_motherboardTechspecService;

    public function __construct()
    {
        $this->_manufacturerService = new ManufacturerService;
        $this->_motherboardService = new MotherboardService;
        $this->_categoryService = new CategoryService;
        $this->_motherboardOverviewService = new MotherboardOverviewService;
        $this->_motherboardSupportService = new MotherboardSupportService;
        $this->_motherboardTechspecService = new MotherboardTechspecService;
    }

    /**
     * Import motherboards from the API.
     *
     * @return void
     */
    public function importMotherboard($motherboard)
    {
        $motherboardItem = $motherboard['motherboards_item'] ?? null;
        if (empty($motherboardItem)) {
            return;
        }
        $manufacturerSaved = $this->_manufacturerService
            ->saveManufacturerFromMotherboardItemApi($motherboardItem);
        if (empty($manufacturerSaved)) {
            return;
        }
        $this->_categoryService
            ->saveCategoryFromMotherboardItemApi($motherboardItem);
        $motherboardSaved = $this->_motherboardService->saveMotherboardFromMotherboardItemApi($motherboardItem, $manufacturerSaved->id);
        if (empty($motherboardSaved)) {
            error_log('Motherboard not saved');

            return;
        }

        $this->_motherboardOverviewService
            ->saveMotherboardOverviewsFromMotherboardApi(
                $motherboard,
                $motherboardSaved->id
            );

        $this->_motherboardSupportService
            ->saveMotherboardSupportFromMotherboardApi(
                $motherboard,
                $motherboardSaved->id
            );

        $this->_motherboardTechspecService
            ->saveMotherboardTechspecFromMotherboardApi(
                $motherboard,
                $motherboardSaved->id
            );
    }
}
