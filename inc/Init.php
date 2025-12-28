<?php
/**
 * @package  QuickAppointments
 */
namespace Inc;

final class Init
{
	/**
	 * Store all the classes inside an array
	 * @return array Full list of classes
	 */
	public static function getServices()
	{
		return [
			Base\QC_Enqueue::class,
			Base\QC_Settings_Links::class,
			Pages\QC_Dashboard::class,
			Pages\QC_Settings::class,
			Pages\QC_Authenticate::class,
			Base\QC_Off_Dates_Ajax_Handler::class,
			Base\QC_Remove_Off_Dates_Ajax_Handler::class,
			Base\QC_Show_Off_Dates_Ajax_Handler::class,
			Base\QC_Update_Status_Ajax_Handler::class,
		];
	}

	/**
	 * Loop through the classes, initialize them,
	 * and call the register() method if it exists
	 * @return
	 */
	public static function registerServices()
	{
		foreach (self::getServices() as $class) {
			$service = self::instantiate($class);
			if (method_exists($service, 'register')) {
				$service->register();
			}
		}
	}

	/**
	 * Initialize the class
	 * @param  class $class    class from the services array
	 * @return class instance  new instance of the class
	 */
	private static function instantiate($class)
	{
		$service = new $class();

		return $service;
	}
}